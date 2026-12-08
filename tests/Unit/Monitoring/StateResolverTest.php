<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\StateReason;
use App\Services\Monitoring\Core\StateResolver;
use App\Support\Monitoring\MonitorSnapshot;
use App\Support\Monitoring\ResolutionContext;
use App\Support\Monitoring\Thresholds;
use Tests\Unit\Monitoring\MonitoringFixtures as F;

/** Bir anlık görüntü ve bağlam kurar; yalnızca verilen alanlar varsayılandan farklıdır. */
function resolverSnapshot(array $overrides = []): MonitorSnapshot
{
    return new MonitorSnapshot(...[
        'health' => HealthState::Up,
        'reason' => StateReason::Healthy,
        'lastProbeAt' => F::now()->subSeconds(30),
        'lastSignalAt' => F::now()->subSeconds(30),
        ...$overrides,
    ]);
}

function resolverContext(array $overrides = []): ResolutionContext
{
    return new ResolutionContext(...[
        'now' => F::now(),
        'thresholds' => new Thresholds,
        ...$overrides,
    ]);
}

it('follows the documented priority order', function (array $snapshot, array $context, HealthState $expected): void {
    $resolved = (new StateResolver)->resolve(resolverSnapshot($snapshot), resolverContext($context));

    expect($resolved->state)->toBe($expected);
})->with(fn (): array => [
    'paused beats everything' => [['isEnabled' => false, 'isFlapping' => true, 'health' => HealthState::Down], ['inMaintenance' => true], HealthState::Paused],
    'maintenance beats stale and down' => [['health' => HealthState::Down, 'lastProbeAt' => F::now()->subDay()], ['inMaintenance' => true], HealthState::Maintenance],
    'pending beats stale when there is no signal' => [['health' => null, 'lastSignalAt' => null, 'lastProbeAt' => null], [], HealthState::Pending],
    'stale beats flapping' => [['isFlapping' => true, 'lastProbeAt' => F::now()->subHour()], [], HealthState::Stale],
    'flapping beats down' => [['isFlapping' => true, 'health' => HealthState::Down], [], HealthState::Flapping],
    'down beats degraded' => [['health' => HealthState::Down], [], HealthState::Down],
    'degraded' => [['health' => HealthState::Degraded], [], HealthState::Degraded],
    'up' => [[], [], HealthState::Up],
]);

it('stays pending after only a failed first check', function (): void {
    $resolved = (new StateResolver)->resolve(
        resolverSnapshot(['health' => null]),
        resolverContext(),
    );

    expect($resolved->state)->toBe(HealthState::Pending)->and($resolved->reason)->toBe(StateReason::AwaitingFirstCheck);
});

it('marks a probed monitor stale after max(5 x interval, 10 minutes) without a probe', function (): void {
    $fresh = (new StateResolver)->resolve(resolverSnapshot(['lastProbeAt' => F::now()->subSeconds(599)]), resolverContext());
    $stale = (new StateResolver)->resolve(resolverSnapshot(['lastProbeAt' => F::now()->subSeconds(601)]), resolverContext());

    expect($fresh->state)->toBe(HealthState::Up)
        ->and($stale->state)->toBe(HealthState::Stale)
        ->and($stale->reason)->toBe(StateReason::NoSignal);
});

it('does not let a passive signal hide a dead probe engine of a probed monitor', function (): void {
    $resolved = (new StateResolver)->resolve(
        resolverSnapshot(['lastProbeAt' => F::now()->subHour(), 'lastPassiveAt' => F::now()->subSeconds(5), 'lastSignalAt' => F::now()->subSeconds(5)]),
        resolverContext(),
    );

    expect($resolved->state)->toBe(HealthState::Stale);
});

it('marks a passive-only monitor stale after 36 hours and healthy again on a fresh signal', function (): void {
    $passive = fn (int $hoursAgo): MonitorSnapshot => resolverSnapshot([
        'health' => null,
        'probeEnabled' => false,
        'lastProbeAt' => null,
        'lastPassiveAt' => F::now()->subHours($hoursAgo),
        'lastSignalAt' => F::now()->subHours($hoursAgo),
    ]);

    $resolver = new StateResolver;

    expect($resolver->resolve($passive(35), resolverContext())->state)->toBe(HealthState::Up)
        ->and($resolver->resolve($passive(37), resolverContext())->state)->toBe(HealthState::Stale);
});

it('reports lost contact once the monitor is silent longer than the lost-after days', function (): void {
    $resolver = new StateResolver;
    $silent = fn (int $days): MonitorSnapshot => resolverSnapshot([
        'probeEnabled' => false,
        'lastProbeAt' => null,
        'lastPassiveAt' => F::now()->subDays($days),
        'lastSignalAt' => F::now()->subDays($days),
    ]);

    expect($resolver->resolve($silent(2), resolverContext())->reason)->toBe(StateReason::NoSignal)
        ->and($resolver->resolve($silent(8), resolverContext())->reason)->toBe(StateReason::LostContact)
        ->and($resolver->resolve($silent(8), resolverContext())->state)->toBe(HealthState::Stale);
});

it('never marks anything stale while the monitoring engine is stopped', function (): void {
    $resolved = (new StateResolver)->resolve(
        resolverSnapshot(['lastProbeAt' => F::now()->subDays(3), 'health' => HealthState::Down]),
        resolverContext(['engineHealthy' => false]),
    );

    expect($resolved->state)->toBe(HealthState::Down);
});

it('treats a passive-only monitor with a signal but no health as up', function (): void {
    $resolved = (new StateResolver)->resolve(
        resolverSnapshot(['health' => null, 'probeEnabled' => false, 'lastProbeAt' => null, 'lastPassiveAt' => F::now()->subMinutes(5)]),
        resolverContext(),
    );

    expect($resolved->state)->toBe(HealthState::Up);
});

it('honors a per-monitor stale threshold', function (): void {
    $resolved = (new StateResolver)->resolve(
        resolverSnapshot(['probeEnabled' => false, 'lastProbeAt' => null, 'lastPassiveAt' => F::now()->subHours(3), 'lastSignalAt' => F::now()->subHours(3)]),
        resolverContext(['thresholds' => new Thresholds(staleAfterMinutes: 120)]),
    );

    expect($resolved->state)->toBe(HealthState::Stale);
});
