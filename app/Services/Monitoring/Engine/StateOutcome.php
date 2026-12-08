<?php

namespace App\Services\Monitoring\Engine;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use Carbon\CarbonImmutable;

/**
 * Bir değerlendirmenin görünen durumda yarattığı değişiklik: yeni durum, açılan/çözülen olay.
 * Değerlendirme işlemi bittikten sonra olay ve bildirim yayınlamak için taşınır.
 */
final readonly class StateOutcome
{
    public function __construct(
        public InstallationMonitor $monitor,
        public ?HealthState $from,
        public HealthState $to,
        public StateReason $reason,
        public CarbonImmutable $at,
        public ?MonitoringIncident $incident = null,
        public bool $incidentOpened = false,
        public ?MonitoringIncident $resolvedIncident = null,
    ) {}
}
