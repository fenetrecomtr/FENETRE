<?php

namespace App\Jobs\Monitoring;

use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Services\Monitoring\Probe\ProbeTargetResolver;
use App\Services\Monitoring\Probe\SsrfGuard;
use App\Services\Monitoring\Probe\TlsExpiryReader;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Günde bir tüm https izleyicilerinin sertifika bitiş tarihini zorla tazeler (önbelleği atlar). Denetimin kendisi
 * sertifikayı önbellekten okuduğundan, yenilenen sertifika en geç bu işle görünür; durum kararını yine denetim verir.
 */
class RefreshTlsExpiry implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct()
    {
        $this->onQueue((string) config('monitoring.queues.probe'));
    }

    public function handle(ProbeTargetResolver $targets, SsrfGuard $guard, TlsExpiryReader $reader, ThresholdsResolver $thresholds): void
    {
        InstallationMonitor::query()
            ->where('is_enabled', true)
            ->where('probe_enabled', true)
            ->with('installation')
            ->each(function (InstallationMonitor $monitor) use ($targets, $guard, $reader, $thresholds): void {
                try {
                    $limits = $thresholds->for($monitor);
                    $target = $targets->for($monitor, $limits);

                    if ($target->scheme !== 'https') {
                        return;
                    }

                    $expiresAt = $reader->read($guard->assertPublicAddress($target->host), $limits->probeTimeoutSeconds, refresh: true);

                    if ($expiresAt !== null) {
                        $monitor->forceFill(['tls_expires_at' => $expiresAt])->saveQuietly();
                    }
                } catch (Throwable) {
                    // Ulaşılamayan hedefin sertifikası okunamaz; durumu zaten düzenli denetim bildirir.
                }
            });
    }
}
