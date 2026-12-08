<?php

use App\Services\Monitoring\Core\SlaCalculator;
use App\Support\Monitoring\TimeInterval;
use Carbon\CarbonImmutable;

/** UTC'de verilen tarih aralığı. */
function slaInterval(string $start, string $end): TimeInterval
{
    return new TimeInterval(CarbonImmutable::parse($start, 'UTC'), CarbonImmutable::parse($end, 'UTC'));
}

it('allows 43.2 minutes of downtime for 99.9 percent over thirty days', function (): void {
    $period = slaInterval('2026-11-01 00:00:00', '2026-12-01 00:00:00');

    $report = (new SlaCalculator)->calculate($period, [], [], '99.900');

    expect($report->allowedDowntimeSeconds)->toBe(2592)->and($report->achieved)->toBe('100.000')
        ->and($report->remainingBudgetSeconds)->toBe(2592)->and($report->met)->toBeTrue();
});

it('subtracts the overlap with maintenance from downtime', function (): void {
    $period = slaInterval('2026-11-01 00:00:00', '2026-12-01 00:00:00');
    $down = [slaInterval('2026-11-10 10:00:00', '2026-11-10 11:00:00')];
    $maintenance = [slaInterval('2026-11-10 10:30:00', '2026-11-10 12:00:00')];

    $report = (new SlaCalculator)->calculate($period, $down, $maintenance, '99.900');

    // 1 saatlik kesintinin 30 dakikası bakımdadır: yalnız 1800 sn sayılır; bakım dönemden de düşer.
    expect($report->downtimeSeconds)->toBe(1800)->and($report->maintenanceSeconds)->toBe(5400)
        ->and($report->periodSeconds)->toBe(2592000);
});

it('flags a missed target and a negative remaining budget', function (): void {
    $period = slaInterval('2026-11-01 00:00:00', '2026-12-01 00:00:00');
    $down = [slaInterval('2026-11-10 10:00:00', '2026-11-10 11:00:00')];

    $report = (new SlaCalculator)->calculate($period, $down, [], '99.900');

    expect($report->met)->toBeFalse()->and($report->downtimeSeconds)->toBe(3600)
        ->and($report->remainingBudgetSeconds)->toBe(2592 - 3600)
        ->and($report->achieved)->toBe('99.861');
});

it('clips downtime that crosses the period boundary', function (): void {
    $period = slaInterval('2026-11-01 00:00:00', '2026-12-01 00:00:00');
    $down = [slaInterval('2026-10-31 23:00:00', '2026-11-01 01:00:00'), slaInterval('2026-11-30 23:30:00', '2026-12-01 03:00:00')];

    $report = (new SlaCalculator)->calculate($period, $down, [], '99.000');

    expect($report->downtimeSeconds)->toBe(3600 + 1800);
});

it('merges overlapping downtime intervals only once', function (): void {
    $period = slaInterval('2026-11-01 00:00:00', '2026-12-01 00:00:00');
    $down = [slaInterval('2026-11-10 10:00:00', '2026-11-10 11:00:00'), slaInterval('2026-11-10 10:30:00', '2026-11-10 11:30:00')];

    expect((new SlaCalculator)->calculate($period, $down, [], '99.000')->downtimeSeconds)->toBe(5400);
});

it('reports no achieved percentage when the whole period was maintenance', function (): void {
    $period = slaInterval('2026-11-01 00:00:00', '2026-11-02 00:00:00');

    $report = (new SlaCalculator)->calculate($period, [], [$period], '99.900');

    expect($report->achieved)->toBeNull()->and($report->met)->toBeTrue();
});
