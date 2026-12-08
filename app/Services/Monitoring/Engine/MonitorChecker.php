<?php

namespace App\Services\Monitoring\Engine;

use App\Enums\Monitoring\ProbeFailure;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Probe\ProbeResultDto;
use Carbon\CarbonImmutable;

/**
 * "Şimdi kontrol et": tek izleyiciyi hemen denetler ve sonucu normal akışla (geçmiş, durum, olay, bildirim)
 * işler. Panel eylemi, kuyruk işi ve `monitoring:probe` komutu aynı servisi kullanır.
 */
class MonitorChecker
{
    public function __construct(
        private readonly ProbeBatchRunner $runner,
        private readonly HealthEvaluator $evaluator,
    ) {}

    public function checkNow(InstallationMonitor $monitor): ProbeResultDto
    {
        // Denetimi kapalı (yalnız pasif sinyal bekleyen) izleyicinin denetlenecek bir hedefi yoktur.
        if (! $monitor->probe_enabled) {
            return ProbeResultDto::failed(ProbeFailure::BlockedTarget, CarbonImmutable::now());
        }

        $result = $this->runner->probe($monitor->loadMissing('installation'));

        $this->evaluator->onProbe($monitor, $result);

        return $result;
    }
}
