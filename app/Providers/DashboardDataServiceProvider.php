<?php

namespace App\Providers;

use App\Http\Middleware\RequirePrivateBroadcastChannel;
use App\Services\Dashboard\Console\DashboardPruneCommand;
use App\Services\Dashboard\Console\DashboardSnapshotCommand;
use App\Services\Dashboard\Console\DashboardWarmCommand;
use App\Services\Dashboard\DashboardPreferenceRepository;
use App\Support\Dashboard\Cache\DashboardEpoch;
use App\Support\Dashboard\Cache\DashboardInvalidation;
use Filament\Actions\Imports\Jobs\ImportCsv;
use Illuminate\Contracts\Queue\Job as JobContract;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Kontrol Paneli: widget kayıt defteri, alan olayı dinleyicileri (önbellek geçersiz kılma) ve komutlar.
 *
 * Bu sınıf ortak bir kayıt noktasıdır: ilgili alanın görevi servis bağlarını `register()`, oran sınırlayıcı ve
 * dinleyicilerini `boot()` içine ekler. Böylece `AppServiceProvider` ve `bootstrap/app.php` ortak dosya olarak kalır.
 */
class DashboardDataServiceProvider extends ServiceProvider
{
    /** Servis bağları. */
    public function register(): void
    {
        // İstek (ve kuyruk işi) ömrü boyunca tek örnek: tercih satırı bileşen başına yeniden sorgulanmaz.
        $this->app->scoped(DashboardPreferenceRepository::class);
    }

    /** Dinleyici, komut ve zamanlama kayıtlarını başlatır. */
    public function boot(): void
    {
        DashboardInvalidation::register();
        $this->throttleBroadcastAuth();
        $this->pauseSignalsDuringImports();

        if ($this->app->runningInConsole()) {
            $this->commands([DashboardSnapshotCommand::class, DashboardWarmCommand::class, DashboardPruneCommand::class]);
        }
    }

    /**
     * Yayın kanalı yetkilendirme ucuna (`/broadcasting/auth`) kullanıcı/IP başına dakikalık sınır ve yalnız `private-`
     * kanal kuralı ekler.
     * Uç `bootstrap/app.php` içindeki `channels:` kaydıyla yalnız `web` grubuyla gelir; sınır rotalar yüklendikten sonra eklenir.
     */
    private function throttleBroadcastAuth(): void
    {
        $this->app->booted(function (): void {
            foreach (Route::getRoutes()->getRoutes() as $route) {
                if ($route->uri() === 'broadcasting/auth') {
                    $route->middleware([
                        'throttle:'.(int) config('panel.realtime.auth_attempts_per_minute', 60).',1',
                        RequirePrivateBroadcastChannel::class,
                    ]);
                }
            }
        });
    }

    /**
     * Toplu içe aktarma parçası (örn. müşteri CSV) çalışırken alan sinyalleri bekletilir; parça bitince alan başına TEK
     * sinyal çıkar (sinyal fırtınası önlenir). Çağ numarası her satırda yine artar, bu yüzden veri bayat kalmaz.
     */
    private function pauseSignalsDuringImports(): void
    {
        $isImport = fn (JobContract $job): bool => $job->resolveName() === ImportCsv::class;

        Event::listen(JobProcessing::class, function (JobProcessing $event) use ($isImport): void {
            if ($isImport($event->job)) {
                DashboardEpoch::pause();
            }
        });

        foreach ([JobProcessed::class, JobFailed::class, JobExceptionOccurred::class] as $finished) {
            Event::listen($finished, function (JobProcessed|JobFailed|JobExceptionOccurred $event) use ($isImport): void {
                if ($isImport($event->job)) {
                    DashboardEpoch::resume();
                }
            });
        }
    }
}
