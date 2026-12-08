<?php

use App\Enums\Currency;
use App\Support\Dashboard\DashboardFilter;
use Carbon\CarbonImmutable;

it('builds an inclusive custom range as a half-open interval', function () {
    $filter = DashboardFilter::custom(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-31'), Currency::EUR);

    expect($filter->from->toDateString())->toBe('2026-01-01')
        ->and($filter->to->toDateString())->toBe('2026-02-01')
        ->and($filter->currency)->toBe(Currency::EUR);
});

it('rejects a custom range whose end precedes its start', function () {
    DashboardFilter::custom(CarbonImmutable::parse('2026-02-10'), CarbonImmutable::parse('2026-02-09'));
})->throws(InvalidArgumentException::class);

it('rejects a custom range longer than the configured maximum', function () {
    config(['panel.dashboard.max_custom_range_days' => 730]);

    DashboardFilter::custom(CarbonImmutable::parse('2024-01-01'), CarbonImmutable::parse('2026-01-02'));
})->throws(InvalidArgumentException::class);

it('accepts a custom range of exactly the maximum length', function () {
    config(['panel.dashboard.max_custom_range_days' => 730]);

    $filter = DashboardFilter::custom(CarbonImmutable::parse('2024-01-01'), CarbonImmutable::parse('2025-12-30'));

    expect($filter->from->diffInDays($filter->to))->toBe(730.0);
});

it('produces stable but distinct cache hashes per range and currency', function () {
    $a = DashboardFilter::custom(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-10'));
    $b = DashboardFilter::custom(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-10'), Currency::USD);

    expect($a->hash())->toBe(DashboardFilter::custom(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-10'))->hash())
        ->and($a->hash())->not->toBe($b->hash());
});
