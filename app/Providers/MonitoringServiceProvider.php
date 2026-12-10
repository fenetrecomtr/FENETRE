<?php

namespace App\Providers;

use App\Listeners\Monitoring\NotifyCriticalAlerts;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\StateChange;
use App\Policies\MonitoringComponentPolicy;
use App\Policies\MonitoringIncidentPolicy;
use App\Policies\MonitoringMaintenanceWindowPolicy;
use App\Policies\MonitoringMonitorPolicy;
use App\Policies\MonitoringRecordPolicy;
use App\Services\Monitoring\Live\LiveEventSubscriber;
use App\Services\Monitoring\Status\Console\RefreshComponentsCommand;
use App\Services\Monitoring\Status\Subscriptions\PublicSurfaceWatcher;
use App\Support\Monitoring\Console\PruneCommand;
use App\Support\Monitoring\Console\RollupCommand;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * İzleme: politika eşlemeleri, canlı akış aboneleri, durum sayfası zamanlaması, oran sınırlayıcıları ve komutlar.
 *
 * Bu sınıf ortak bir kayıt noktasıdır: ilgili alanın kayıtları `boot()` içine eklenir (servis bağı gerekirse
 * `register()` eklenir). Böylece `AppServiceProvider` ve `bootstrap/app.php` ortak dosya olarak kalır.
 */
class MonitoringServiceProvider extends ServiceProvider
{
    /** Dinleyici, oran sınırlayıcı ve ara katman kayıtlarını başlatır. */
    public function boot(): void
    {
        // Modeller `Monitoring` alt ad alanında ve politika adları `Monitoring` önekli olduğundan otomatik keşif yetmez.
        Gate::policy(InstallationMonitor::class, MonitoringMonitorPolicy::class);
        Gate::policy(MonitoringIncident::class, MonitoringIncidentPolicy::class);
        Gate::policy(MaintenanceWindow::class, MonitoringMaintenanceWindowPolicy::class);
        Gate::policy(StateChange::class, MonitoringRecordPolicy::class);
        Gate::policy(ProbeResult::class, MonitoringRecordPolicy::class);
        Gate::policy(Component::class, MonitoringComponentPolicy::class);

        if (config('monitoring.allow_private_targets') && $this->app->isProduction()) {
            throw new \RuntimeException('MONITORING_ALLOW_PRIVATE_TARGETS must not be enabled in production (SSRF protection).');
        }

        $this->registerLiveStream();
        $this->registerStatusPage();

        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneCommand::class,
                RollupCommand::class,
                RefreshComponentsCommand::class,
            ]);
        }
    }

    /** Canlı akış: motorun durum ve olay olaylarını Reverb'e yayınlayan abone. */
    private function registerLiveStream(): void
    {
        Event::subscribe(LiveEventSubscriber::class);
        Event::subscribe(NotifyCriticalAlerts::class);
    }

    /** Halka açık durum sayfası: bileşen çizelgesi, değişim izleyicisi ve hız sınırları. */
    private function registerStatusPage(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('monitoring:status-refresh')->everyMinute()->withoutOverlapping()->runInBackground();
        });

        $this->app->make(PublicSurfaceWatcher::class)->register();

        // Sayfa ve beslemeler: IP başına dakikada 120 okuma.
        RateLimiter::for('status-page', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));

        // Abonelik isteği: IP başına dakikada 5, aynı adres için saatte 3 (başkasının adresini doldurmak engellenir).
        RateLimiter::for('status-subscribe', fn (Request $request): array => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(3)->by('email:'.hash('sha256', mb_strtolower(trim((string) $request->input('email'))))),
        ]);

        // Heartbeat ucu: token başına dakikada 6 çağrı; token tahminini sınırlamak için IP başına genel sınır.
        // Rota önbelleğinde rota dosyası çalışmadığından sınırlayıcı burada kaydedilir.
        RateLimiter::for('monitoring-heartbeat', fn (Request $request): array => [
            Limit::perMinute(6)->by('token:'.$request->route('token')),
            Limit::perMinute(60)->by('ip:'.$request->ip()),
        ]);
    }
}
