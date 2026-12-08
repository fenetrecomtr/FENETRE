<?php

use App\Enums\Monitoring\ProbeOutcome;
use App\Support\Monitoring\Thresholds;

it('has the documented defaults', function (): void {
    $thresholds = new Thresholds;

    expect($thresholds->downAfterFailures)->toBe(3)
        ->and($thresholds->upAfterSuccesses)->toBe(2)
        ->and($thresholds->degradedLatencyMs)->toBe(2000)
        ->and($thresholds->flapStartPercent)->toBe(50)
        ->and($thresholds->flapStopPercent)->toBe(25)
        ->and($thresholds->intermittentFailureCount())->toBe(2)
        ->and($thresholds->probeStaleSeconds())->toBe(600)
        ->and($thresholds->passiveStaleSeconds())->toBe(2160 * 60);
});

it('derives the probe stale limit from the interval', function (): void {
    expect((new Thresholds(probeIntervalSeconds: 300))->probeStaleSeconds())->toBe(1500)
        ->and((new Thresholds(probeIntervalSeconds: 60))->probeStaleSeconds())->toBe(600);
});

it('classifies a latency as ok or slow', function (): void {
    $thresholds = new Thresholds(degradedLatencyMs: 1000);

    expect($thresholds->classify(1000))->toBe(ProbeOutcome::Ok)
        ->and($thresholds->classify(1001))->toBe(ProbeOutcome::Slow);
});

it('rejects out-of-range or contradictory values', function (array $overrides): void {
    expect(fn () => new Thresholds(...$overrides))->toThrow(InvalidArgumentException::class);
})->with(fn (): array => [
    'interval too short' => [['probeIntervalSeconds' => 5]],
    'retry not shorter than interval' => [['probeIntervalSeconds' => 60, 'retryIntervalSeconds' => 60]],
    'zero failures to go down' => [['downAfterFailures' => 0]],
    'flap start not above stop' => [['flapStartPercent' => 25, 'flapStopPercent' => 25]],
    'min results above window' => [['flapWindow' => 10, 'flapMinResults' => 11]],
    'warn days below degraded days' => [['tlsWarnDays' => 1, 'tlsDegradedDays' => 3]],
    'sla target above one hundred' => [['slaTarget' => '100.5']],
    'sla target not numeric' => [['slaTarget' => 'high']],
]);

it('accepts a fully custom valid set', function (): void {
    $thresholds = new Thresholds(probeIntervalSeconds: 300, retryIntervalSeconds: 60, slaTarget: '99.95', degradedFailureRatioPercent: 50);

    expect($thresholds->intermittentFailureCount())->toBe(5)->and($thresholds->slaTarget)->toBe('99.95');
});
