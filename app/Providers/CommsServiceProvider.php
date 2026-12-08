<?php

namespace App\Providers;

use App\Services\Comms\Dns\DnsResolver;
use App\Services\Comms\Dns\SystemDnsResolver;
use App\Services\Comms\Drivers\CommsDriverRegistrar;
use App\Services\Comms\Transport\LaravelMailTransport;
use App\Services\Comms\Transport\LogMailTransport;
use App\Services\Comms\Transport\LogSmsGateway;
use App\Services\Comms\Transport\MailTransportManager;
use App\Services\Comms\Transport\NullMailTransport;
use App\Services\Comms\Transport\NullSmsGateway;
use App\Services\Comms\Transport\SmsGatewayManager;
use App\Support\Comms\RuntimeCommsConfig;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * İletişim altyapısı: e-posta/SMS sürücü kayıt defterleri ve gönderim hız sınırlayıcıları.
 * Yeni sürücü (SMTP profili, NetGSM, Twilio ...) ilgili yöneticiye `register()` ile eklenir; çağıran kod sürücüyü bilmez.
 */
class CommsServiceProvider extends ServiceProvider
{
    /** Servis bağlarını kaydeder. */
    public function register(): void
    {
        // Panelden girilen SMTP/SMS/IMAP ayarları yapılandırmaya, ilk iletişim kullanımında bir kez uygulanır.
        $this->app->singleton(RuntimeCommsConfig::class);
        $this->app->bind(DnsResolver::class, SystemDnsResolver::class);

        $this->app->singleton(MailTransportManager::class, function (): MailTransportManager {
            $this->app->make(RuntimeCommsConfig::class)->ensureApplied();

            $manager = new MailTransportManager;
            $manager->register('log', fn () => new LogMailTransport);
            $manager->register('null', fn () => new NullMailTransport);
            $manager->register('laravel', fn () => new LaravelMailTransport);
            CommsDriverRegistrar::mail($manager);

            return $manager;
        });

        $this->app->singleton(SmsGatewayManager::class, function (): SmsGatewayManager {
            $this->app->make(RuntimeCommsConfig::class)->ensureApplied();

            $manager = new SmsGatewayManager;
            $manager->register('log', fn () => new LogSmsGateway);
            $manager->register('null', fn () => new NullSmsGateway);
            CommsDriverRegistrar::sms($manager);

            return $manager;
        });
    }

    /** Dinleyici, oran sınırlayıcı ve ara katman kayıtlarını başlatır. */
    public function boot(): void
    {
        // Çalışan kuyruk işçisi, panelden değişen iletişim ayarlarını (SMTP/SMS kimlikleri) bir sonraki işte alır.
        Queue::before(fn () => $this->app->make(RuntimeCommsConfig::class)->syncWithStore());

        RateLimiter::for('comms-mail', fn () => Limit::perMinute(max((int) config('comms.mail.max_per_minute'), 1))->by('comms-mail'));
        // Herkese açık tercih sayfası ve tek tıkla çıkış: IP başına (imzalı bağlantıyı tahmin etmeye karşı ek katman).
        RateLimiter::for('comms-preferences', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('comms-sms', fn () => Limit::perMinute(max((int) config('comms.sms.max_per_minute'), 1))->by('comms-sms'));
    }
}
