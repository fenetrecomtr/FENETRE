<?php

namespace App\Support\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\StateReason;
use App\Models\Monitoring\InstallationMonitor;
use Carbon\CarbonImmutable;

/**
 * Bir izleyicinin durum makinesi için gereken anlık görüntüsü (değişmez, veritabanından bağımsız).
 *
 * `recentOutcomes` en eskiden en yeniye, bu gözlemden ÖNCEKİ sayılan sonuçlardır (en çok `Thresholds::RECENT_WINDOW`
 * adet; bakımda gelenler dahil değildir). `health` yalnızca up/degraded/down olabilir; hiç değerlendirme yoksa null.
 */
final readonly class MonitorSnapshot
{
    /** @param list<ProbeOutcome> $recentOutcomes */
    public function __construct(
        public ?HealthState $health = null,
        public ?StateReason $reason = null,
        public int $consecutiveFailures = 0,
        public int $consecutiveSuccesses = 0,
        public int $consecutiveSlow = 0,
        public bool $isFlapping = false,
        public bool $isEnabled = true,
        public bool $probeEnabled = true,
        public ?CarbonImmutable $lastProbeAt = null,
        public ?CarbonImmutable $lastPassiveAt = null,
        public ?CarbonImmutable $lastSignalAt = null,
        public array $recentOutcomes = [],
    ) {}

    /** @param list<ProbeOutcome> $recentOutcomes */
    public static function fromMonitor(InstallationMonitor $monitor, array $recentOutcomes = []): self
    {
        return new self(
            health: $monitor->health,
            reason: $monitor->state_reason,
            consecutiveFailures: $monitor->consecutive_failures,
            consecutiveSuccesses: $monitor->consecutive_successes,
            consecutiveSlow: $monitor->consecutive_slow,
            isFlapping: $monitor->is_flapping,
            isEnabled: $monitor->is_enabled,
            probeEnabled: $monitor->probe_enabled,
            lastProbeAt: $monitor->last_probe_at,
            lastPassiveAt: $monitor->last_passive_at,
            lastSignalAt: $monitor->last_signal_at,
            recentOutcomes: $recentOutcomes,
        );
    }
}
