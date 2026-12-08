<?php

use App\Services\Billing\Money\BrickMoneyCalculator;
use App\Services\Billing\Pricing\ProrationCalculator;
use App\Services\Billing\Pricing\ProrationWindow;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->calculator = new ProrationCalculator(new BrickMoneyCalculator);
    $this->start = CarbonImmutable::parse('2026-01-01 00:00:00');
    $this->end = CarbonImmutable::parse('2026-01-31 00:00:00');
});

it('prorates by remaining days over the period length', function (string $now, string $expected, int $remaining) {
    $result = $this->calculator->prorate('300.00', new ProrationWindow($this->start, $this->end, CarbonImmutable::parse($now)), 'TRY');

    expect($result->amount)->toBe($expected)
        ->and($result->remainingDays)->toBe($remaining)
        ->and($result->totalDays)->toBe(30);
})->with([
    'first day (full period)' => ['2026-01-01 00:00:00', '300.0000', 30],
    'mid period' => ['2026-01-11 00:00:00', '200.0000', 20],
    'partial day counts as a full day' => ['2026-01-11 12:00:00', '200.0000', 20],
    'last day' => ['2026-01-30 00:00:00', '10.0000', 1],
    'period end' => ['2026-01-31 00:00:00', '0.0000', 0],
    'after the end is clamped to zero' => ['2026-02-05 00:00:00', '0.0000', 0],
    'before the start never exceeds the unit price' => ['2025-12-20 00:00:00', '300.0000', 30],
]);

it('rounds the prorated amount half up to the currency', function () {
    $result = $this->calculator->prorate('100.00', new ProrationWindow($this->start, $this->end, CarbonImmutable::parse('2026-01-21 00:00:00')), 'TRY');

    expect($result->amount)->toBe('33.3300');
});
