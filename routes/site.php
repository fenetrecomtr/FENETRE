<?php

use App\Http\Controllers\Site\MarkdownTwinController;
use App\Http\Controllers\Site\PreviewController;
use App\Http\Controllers\Site\SeoSitemapController;
use App\Http\Controllers\Site\SiteController;
use App\Site\Rendering\Cache\ServeSitePageCache;
use App\Site\Rendering\ResolveSiteLocale;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Herkese açık site rotaları (grup: web) — en son yüklenir
|--------------------------------------------------------------------------
| URL şeması (`App\Site\Routing\SiteUrlPolicy`): ana dil ÖNEKSİZ (`/`, `/iletisim/`), diğer diller `/en/`, `/de/`, `/fr/`,
| `/nl/` önekli; `/tr/...` hiç yoktur (404). Panel, API ve teknik uçlar bu dosyadan ÖNCE kayıtlıdır; yol çözümü
| `App\Site\Routing\RouteResolver` ile yapılır, sayfayı `App\Site\Rendering\SiteRenderer` basar.
|
| Sıra:
|   1. Çekirdek uçlar         -> imzalı önizleme, site haritası (+ parçalar)
|   2. Alan uçları            -> `routes/site/*.php` (form, arama, blog akışı...); `SiteRoute` ile ana dil + önekli dil kaydı
|   3. Markdown ikizleri      -> `/iletisim.md`, `/en/contact.md`, `/index.md`, `/en/index.md`
|   4. Sayfa yakalayıcı       -> kök dahil tüm içerik adresleri (`Route::fallback`: her zaman en son eşleşir); yönlendirme/410/404 mantığı korunur
|
| Yeni alan ucu eklemek bu dosyayı DEĞİŞTİRMEZ: `routes/site/{alan}.php` dosyası açılır (`SiteRoute::get(...)`).
*/

// Taslak önizleme: imzalı bağlantı + panel oturumu + düzenleme yetkisi gerekir; bu yüzden oturumsuz site grubunun
// DIŞINDADIR (oturum/çerez açık). Genel site yolu değildir: dil öneksizdir, robots.txt'te kapalıdır.
Route::get('_preview/{type}/{publicId}/{locale}', PreviewController::class)
    ->middleware(['signed', 'throttle:60,1'])
    ->where(['type' => 'page|post|profile', 'publicId' => '[0-9A-Za-z]{26}', 'locale' => '[a-z]{2}'])
    ->name('site.preview');

// Genel site oturumsuz ve çerezsizdir (`routes/pwa.php` kalıbı): anonim yanıtlar sunucu önbelleğine ve CDN'e uygundur,
// her ziyaretçi `sessions` tablosuna satır yazmaz. Formlar CSRF yerine imzalı belirteç taşır (`FormToken`).
Route::withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->group(function (): void {
    // Site haritası: dil öneksiz teknik uçlar (indeks + dil/kaynak başına parçalar). Rota adı `sitemap`,
    // robots.txt'deki `Sitemap:` satırının kaynağıdır (`config/seo.php` `sitemap_route`).
    Route::get('sitemap.xml', [SeoSitemapController::class, 'index'])->name('sitemap');
    Route::get('sitemaps/{part}.xml', [SeoSitemapController::class, 'part'])
        ->where('part', '[a-z]{2}-[a-z]+-[0-9]+')
        ->middleware('throttle:60,1')
        ->name('sitemap.part');

    // Sunucu tarafı sayfa önbelleği (`ServeSitePageCache`) dil çözümünden sonra çalışır; yalnız sayfa ve Markdown rotalarına dokunur.
    Route::middleware([ResolveSiteLocale::class, ServeSitePageCache::class])->group(function (): void {
        // 2. Alan uçları: `routes/site/*.php`, yakalayıcıdan ÖNCE yüklenir (sıra ad sırasıdır).
        foreach (glob(__DIR__.'/site/*.php') ?: [] as $siteFile) {
            require $siteFile;
        }

        // 3. Markdown ikizleri (GEO): sayfa yakalayıcıdan önce; dil öneki yoldan çözülür.
        Route::get('{path}.md', MarkdownTwinController::class)->where('path', '.+')->name('site.markdown');

        // 4. Sayfa yakalayıcı: kök ve yol dizinindeki her yayımlı adres. `fallback` olduğu için kayıt sırasından bağımsız olarak
        // EN SON eşleşir (sonradan kaydedilen çerçeve rotaları, örn. `broadcasting/auth`, gölgelenmez).
        Route::fallback(SiteController::class)->name('site.page');
    });
});
