<?php

use App\Http\Controllers\Billing\Middleware\ApplyBillingLocale;
use App\Http\Middleware\AccountPage;
use App\Http\Middleware\AddRobotsHeaders;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustConfiguredProxies;
use App\Http\Responses\StaleSubmission;
use App\Support\Seo\TrustedHosts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function (): void {
            // Konu bazlı rota dosyaları: arama motoru/GEO metin dosyaları, PWA ve kimlik güvenliği uçları.
            Route::middleware('web')->group(base_path('routes/seo.php'));
            Route::middleware('web')->group(base_path('routes/pwa.php'));
            // Kimlik güvenliği uçları: e-postadan hesap kilidi açma.
            Route::middleware('web')->group(base_path('routes/security.php'));

            // Lisans sunucusu API'si (ERP istemci sözleşmesi): oturumsuz, CSRF'siz, ayarlanabilir önekli.
            Route::middleware('api')->prefix(config('licensing.route_prefix'))->group(base_path('routes/license.php'));

            // Dış sistemlerden gelen imzalı çağrılar (ödeme sağlayıcısı, gelen e-posta, izleme sinyali, teslimat geri bildirimi).
            Route::middleware('api')->prefix('hooks')->group(base_path('routes/hooks.php'));

            // Herkese açık site: en son yüklenir; kalıp ve dil yolları panel/API/dosya yollarını gölgelememelidir.
            Route::middleware('web')->group(base_path('routes/site.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Host başlığı yalnız uygulama/site adreslerine ve açık takma adlara izin verir (sahte Host yansıtması engellenir).
        // Alt alan adları güvenilir sayılmaz; yerleşik alt alan kuralı kapalıdır.
        $middleware->trustHosts(at: new TrustedHosts, subdomains: false);

        // Ters vekil (Nginx/CDN) listesi ortamdan (`TRUSTED_PROXIES`) gelir; istemci IP'si buna göre çözülür.
        $middleware->replace(TrustProxies::class, TrustConfiguredProxies::class);

        // Her isteğe izlenebilir kimlik (en başta, günlük bağlamı için) ve her yanıta güvenlik başlıkları.
        // Genel (global) kayıt: Filament paneli `web` grubunu değil kendi ara katman listesini kullandığı için
        // grup kaydı panel yanıtlarını kapsamazdı.
        $middleware->prepend(RequestId::class);

        // Ödeme ve hesap ekranlarının dili hız sınırından önce uygulanır: 429 sayfası ve doğrulama iletileri o dilde çıkar.
        $middleware->prependToPriorityList(ThrottleRequests::class, ApplyBillingLocale::class);
        $middleware->prependToPriorityList(ThrottleRequests::class, AccountPage::class);
        $middleware->append(SecurityHeaders::class);

        // Panel ve API yanıtları dizinlenmez; panel yolu tek kaynaktan (panel yapılandırması) okunur.
        $middleware->append(AddRobotsHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Uzun süre açık kalmış hesap/müşteri alanı formu: boş 419 yerine "kaydedilmedi" iletisi ve yenilenmiş sayfa.
        $exceptions->render(fn (HttpException $exception, Request $request) => $exception->getStatusCode() === 419
            ? app(StaleSubmission::class)->render($request)
            : null);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
