<?php

namespace Tests\Unit\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Services\Monitoring\Core\StateMachine;
use App\Support\Monitoring\MonitorSnapshot;
use App\Support\Monitoring\Observation;
use App\Support\Monitoring\Thresholds;
use App\Support\Monitoring\Transition;
use Carbon\CarbonImmutable;

/** Monitoring testlerinin ortak yardımcıları: sabit saat ve durum makinesi simülasyonu. */
final class MonitoringFixtures
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
    }

    public static function observation(
        ProbeOutcome $outcome,
        ?int $latencyMs = null,
        ?CarbonImmutable $tlsExpiresAt = null,
        ?ProbeFailure $failure = null,
        bool $inMaintenance = false,
        bool $ignored = false,
    ): Observation {
        return new Observation(
            outcome: $outcome,
            at: self::now(),
            failure: $outcome === ProbeOutcome::Fail ? ($failure ?? ProbeFailure::Connect) : null,
            latencyMs: $latencyMs ?? ($outcome === ProbeOutcome::Fail ? null : 200),
            tlsExpiresAt: $tlsExpiresAt,
            inMaintenance: $inMaintenance,
            ignored: $ignored,
        );
    }

    /**
     * Gözlem dizisini sırayla durum makinesine verir; her adımda anlık görüntüyü önceki geçişten günceller.
     *
     * @param  list<ProbeOutcome|Observation>  $steps
     * @return array{0: Transition, 1: MonitorSnapshot}
     */
    public static function simulate(array $steps, ?Thresholds $thresholds = null, ?MonitorSnapshot $start = null): array
    {
        $machine = new StateMachine;
        $thresholds ??= new Thresholds;
        $snapshot = $start ?? new MonitorSnapshot;
        $transition = null;

        foreach ($steps as $step) {
            $observation = $step instanceof Observation ? $step : self::observation($step);
            $transition = $machine->apply($snapshot, $observation, $thresholds);

            $snapshot = new MonitorSnapshot(
                health: $transition->to,
                reason: $transition->reason,
                consecutiveFailures: $transition->consecutiveFailures,
                consecutiveSuccesses: $transition->consecutiveSuccesses,
                consecutiveSlow: $transition->consecutiveSlow,
                recentOutcomes: $transition->counted
                    ? array_slice([...$snapshot->recentOutcomes, $observation->outcome], -Thresholds::RECENT_WINDOW)
                    : $snapshot->recentOutcomes,
            );
        }

        return [$transition, $snapshot];
    }

    public static function health(array $steps, ?Thresholds $thresholds = null): ?HealthState
    {
        return self::simulate($steps, $thresholds)[0]->to;
    }
}
