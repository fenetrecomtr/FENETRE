<?php

namespace App\Services\Monitoring\Passive;

use App\Models\Monitoring\InstallationMonitor;
use Carbon\CarbonImmutable;

/**
 * İsteğe bağlı heartbeat ucunun iş mantığı: token'ı izleyiciyle eşler ve pasif sinyal olarak kaydeder.
 * Token yalnızca SHA-256 özeti olarak saklanır; eşleşmeyen token ile eşleşen arasında davranış farkı yoktur.
 */
class HeartbeatService
{
    public function __construct(private readonly PassiveSignalRecorder $recorder) {}

    /**
     * @param  bool|null  $clientHealthy  İstemcinin bildirdiği sağlık (`status: ok|fail`); bildirilmediyse null
     * @return bool Token geçerliydi mi
     */
    public function ping(string $token, ?string $version = null, ?bool $clientHealthy = null): bool
    {
        $monitor = InstallationMonitor::query()
            ->where('heartbeat_token_hash', hash('sha256', $token))
            ->with('installation')
            ->first();

        if ($monitor === null || $monitor->installation === null) {
            return false;
        }

        $this->recorder->record($monitor->installation, 'heartbeat', $version, CarbonImmutable::now(), $clientHealthy);

        return true;
    }
}
