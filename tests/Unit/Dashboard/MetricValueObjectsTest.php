<?php

use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use App\Support\Dashboard\Direction;
use App\Support\Dashboard\MetricResult;
use App\Support\Dashboard\MetricTrend;
use Carbon\CarbonImmutable;

it('keeps unavailable, empty and zero values apart', function () {
    expect(MetricResult::unavailable()->isUnavailable())->toBeTrue()
        ->and(MetricResult::empty()->isEmpty())->toBeTrue()
        ->and(MetricResult::value(0)->valueOr(99))->toBe(0)
        ->and(MetricResult::unavailable()->valueOr(99))->toBe(99);
});

it('computes trends with exact decimals and no division by zero', function () {
    $up = MetricTrend::between('110.50', '100.00');
    $fromZero = MetricTrend::between('5', '0');
    $down = MetricTrend::between('90', '100', upIsGood: false);

    expect($up->percent)->toBe('10.50')
        ->and($up->direction)->toBe(Direction::Up)
        ->and($fromZero->percent)->toBeNull()
        ->and($down->direction)->toBe(Direction::Down)
        ->and($down->isFavourable())->toBeTrue();
});

it('builds half-open ranges and an equally long previous period', function () {
    $now = CarbonImmutable::parse('2026-12-15 10:00:00', 'UTC');
    config(['app.timezone' => 'UTC']);
    $filter = DashboardFilter::forPreset(DashboardRangePreset::Last7Days, now: $now);

    expect($filter->to->toDateString())->toBe('2026-12-16')
        ->and($filter->from->toDateString())->toBe('2026-12-09')
        ->and($filter->previousPeriod()->to->equalTo($filter->from))->toBeTrue()
        ->and($filter->previousPeriod()->from->toDateString())->toBe('2026-12-02')
        ->and($filter->previousPeriod()->from->diffInSeconds($filter->previousPeriod()->to))->toBe($filter->from->diffInSeconds($filter->to))
        ->and($filter->hash())->not->toBe($filter->previousPeriod()->hash());
});
