<?php

use App\Services\Monitoring\Core\UptimeCalculator;
use App\Support\Monitoring\UptimeCounts;

it('counts ok and slow results as available', function (): void {
    $report = (new UptimeCalculator)->calculate(new UptimeCounts(ok: 90, slow: 8, failed: 2), 100);

    expect($report->percentage)->toBe('98.000')->and($report->counted)->toBe(100);
});

it('rounds down so that an imperfect period is never shown as one hundred percent', function (): void {
    // Üçüncü ondalıktan sonrası yuvarlanmaz, atılır (99,99996 -> 99,999).
    $report = (new UptimeCalculator)->calculate(new UptimeCounts(ok: 99996, failed: 4), 100000);

    expect($report->percentage)->toBe('99.996');

    $almost = (new UptimeCalculator)->calculate(new UptimeCounts(ok: 99999, failed: 1), 100000);

    expect($almost->percentage)->toBe('99.999');

    $subThousandth = (new UptimeCalculator)->calculate(new UptimeCounts(ok: 9999996, failed: 4), 10000000);

    expect($subThousandth->percentage)->toBe('99.999');
});

it('keeps a perfect period at exactly one hundred', function (): void {
    expect((new UptimeCalculator)->calculate(new UptimeCounts(ok: 50), 50)->percentage)->toBe('100.000');
});

it('excludes maintenance results from the denominator', function (): void {
    $report = (new UptimeCalculator)->calculate(new UptimeCounts(ok: 90, failed: 10, maintenance: 300), 400);

    expect($report->percentage)->toBe('90.000')->and($report->counted)->toBe(100);
});

it('returns no percentage for an empty period', function (): void {
    $report = (new UptimeCalculator)->calculate(new UptimeCounts, 100);

    expect($report->percentage)->toBeNull()->and($report->insufficientData)->toBeTrue()->and($report->counted)->toBe(0);
});

it('flags insufficient data when coverage is below ninety percent', function (): void {
    $calculator = new UptimeCalculator;

    $low = $calculator->calculate(new UptimeCounts(ok: 85), 100);
    $enough = $calculator->calculate(new UptimeCounts(ok: 90), 100);

    expect($low->coverage)->toBe('85.000')->and($low->insufficientData)->toBeTrue()
        ->and($enough->coverage)->toBe('90.000')->and($enough->insufficientData)->toBeFalse();
});

it('caps coverage at one hundred percent when retries add extra results', function (): void {
    $report = (new UptimeCalculator)->calculate(new UptimeCounts(ok: 120), 100);

    expect($report->coverage)->toBe('100.000');
});

it('can count degraded responses as downtime', function (): void {
    $counts = new UptimeCounts(ok: 90, slow: 10);

    expect((new UptimeCalculator)->calculate($counts, 100)->percentage)->toBe('100.000')
        ->and((new UptimeCalculator)->calculate($counts, 100, degradedCountsAsDowntime: true)->percentage)->toBe('90.000');
});

it('skips coverage when no expectation is known', function (): void {
    $report = (new UptimeCalculator)->calculate(new UptimeCounts(ok: 10), 0);

    expect($report->coverage)->toBeNull()->and($report->insufficientData)->toBeFalse();
});
