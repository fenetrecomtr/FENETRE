<?php

namespace App\Services\Integration;

use App\Listeners\Integration\AnnounceActivation;
use App\Listeners\Integration\AnnounceInvoice;
use App\Listeners\Integration\AnnounceLicenseIssued;
use App\Listeners\Integration\AnnounceRelease;
use App\Listeners\Integration\RouteHealthResult;
use App\Listeners\Integration\RouteLicenseRejection;
use App\Listeners\Integration\RouteSecurityActivity;
use App\Models\Billing\Invoice;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseCheckLog;
use App\Models\LicenseRelease;
use App\Models\Ops\HealthCheckResult;
use App\Services\Integration\Sweeps\SweepGroup;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Spatie\Activitylog\Models\Activity;

/**
 * Alanlar arası bildirim bağlarının tek kayıt noktası. Alan sınıfları (lisans, faturalama, sağlık, güvenlik) bu bağlardan
 * habersizdir: model olaylarını burada dinleriz, alan olayları (`LicenseModuleRequested`, `IncidentOpened` vb.) ise
 * `app/Listeners/Integration` altından otomatik keşfedilir. `AppServiceProvider` tarafından başlatılır.
 */
final class IntegrationWiring
{
    /**
     * Model olayı => [model sınıfı, olay adı, dinleyici sınıfı, metot].
     *
     * @var list<array{0: class-string, 1: string, 2: class-string, 3: string}>
     */
    private const MODEL_LISTENERS = [
        [License::class, 'created', AnnounceLicenseIssued::class, 'whenCreated'],
        [LicenseActivation::class, 'created', AnnounceActivation::class, 'whenCreated'],
        [LicenseCheckLog::class, 'created', RouteLicenseRejection::class, 'whenCreated'],
        [LicenseRelease::class, 'updated', AnnounceRelease::class, 'whenUpdated'],
        [Invoice::class, 'created', AnnounceInvoice::class, 'whenCreated'],
        [Invoice::class, 'updated', AnnounceInvoice::class, 'whenUpdated'],
        [HealthCheckResult::class, 'created', RouteHealthResult::class, 'whenCreated'],
        [Activity::class, 'created', RouteSecurityActivity::class, 'whenCreated'],
    ];

    /** Günlük taramaların çalışma saati (uygulama saat dilimi). */
    private const DAILY_AT = '08:00';

    public static function register(Application $app): void
    {
        foreach (self::MODEL_LISTENERS as [$model, $event, $listener, $method]) {
            Event::listen("eloquent.{$event}: {$model}", [$listener, $method]);
        }

        // Zamanlayıcı henüz çözülmediyse çözüldüğünde, çözüldüyse hemen kaydedilir.
        $app->afterResolving(Schedule::class, self::schedule(...));

        if ($app->resolved(Schedule::class)) {
            self::schedule($app->make(Schedule::class));
        }

    }

    /** Tarama gruplarını zamanlar: hızlı sinyaller on dakikada, bakiye saatte, tarih hatırlatmaları günde bir. */
    private static function schedule(Schedule $schedule): void
    {
        $schedule->command('integration:sweep --group='.SweepGroup::Frequent->value)->everyTenMinutes()->withoutOverlapping()->onOneServer();
        $schedule->command('integration:sweep --group='.SweepGroup::Hourly->value)->hourlyAt(25)->withoutOverlapping()->onOneServer();
        $schedule->command('integration:sweep --group='.SweepGroup::Daily->value)->dailyAt(self::DAILY_AT)->withoutOverlapping()->onOneServer();
    }
}
