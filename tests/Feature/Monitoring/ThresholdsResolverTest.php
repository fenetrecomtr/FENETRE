<?php

use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Settings\MonitoringSettings;

it('reads the panel settings by default', function (): void {
    $thresholds = app(ThresholdsResolver::class)->for();

    expect($thresholds->downAfterFailures)->toBe(3)
        ->and($thresholds->probeIntervalSeconds)->toBe(60)
        ->and($thresholds->retryIntervalSeconds)->toBe(20)
        ->and($thresholds->slaTarget)->toBe('99.900')
        ->and($thresholds->degradedCountsAsDowntime)->toBeFalse();
});

it('lets changed settings reach the thresholds', function (): void {
    $settings = app(MonitoringSettings::class);
    $settings->down_after_failures = 5;
    $settings->degraded_counts_as_downtime = true;
    $settings->save();

    $thresholds = app(ThresholdsResolver::class)->for();

    expect($thresholds->downAfterFailures)->toBe(5)->and($thresholds->degradedCountsAsDowntime)->toBeTrue();
});

it('prefers the monitor override over the setting', function (): void {
    $monitor = InstallationMonitor::factory()->create([
        'probe_interval_seconds' => 300,
        'probe_timeout_seconds' => 20,
        'degraded_latency_ms' => 5000,
        'stale_after_minutes' => 600,
        'sla_target' => '99.990',
    ]);

    $thresholds = app(ThresholdsResolver::class)->for($monitor->fresh());

    expect($thresholds->probeIntervalSeconds)->toBe(300)
        ->and($thresholds->probeTimeoutSeconds)->toBe(20)
        ->and($thresholds->degradedLatencyMs)->toBe(5000)
        ->and($thresholds->staleAfterMinutes)->toBe(600)
        ->and($thresholds->slaTarget)->toBe('99.990');
});

it('keeps the retry interval below a short custom probe interval', function (): void {
    $monitor = InstallationMonitor::factory()->create(['probe_interval_seconds' => 30]);

    expect(app(ThresholdsResolver::class)->for($monitor->fresh())->retryIntervalSeconds)->toBe(20);

    $settings = app(MonitoringSettings::class);
    $settings->retry_interval_seconds = 45;
    $settings->save();

    expect(app(ThresholdsResolver::class)->for($monitor->fresh())->retryIntervalSeconds)->toBe(29);
});
