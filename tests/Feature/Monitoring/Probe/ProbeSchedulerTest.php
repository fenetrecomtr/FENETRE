<?php

use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Probe\ProbeScheduler;
use App\Support\Monitoring\Thresholds;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

beforeEach(function (): void {
    $this->now = CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
    Date::setTestNow($this->now);
    $this->scheduler = app(ProbeScheduler::class);
});

it('claims monitors that are due, never-probed first', function (): void {
    $never = InstallationMonitor::factory()->create(['next_probe_at' => null]);
    $due = InstallationMonitor::factory()->create(['next_probe_at' => $this->now->subSeconds(30)]);
    $later = InstallationMonitor::factory()->create(['next_probe_at' => $this->now->addMinute()]);

    $claimed = $this->scheduler->claimDue(10, $this->now);

    expect($claimed->pluck('id')->all())->toBe([$never->id, $due->id])
        ->and($claimed->pluck('id')->contains($later->id))->toBeFalse();
});

it('skips disabled monitors and monitors without active probing', function (): void {
    InstallationMonitor::factory()->create(['next_probe_at' => null, 'is_enabled' => false]);
    InstallationMonitor::factory()->passiveOnly()->create(['next_probe_at' => null]);

    expect($this->scheduler->claimDue(10, $this->now))->toBeEmpty();
});

it('does not hand the same monitor out twice', function (): void {
    InstallationMonitor::factory()->count(3)->create(['next_probe_at' => null]);

    $first = $this->scheduler->claimDue(10, $this->now);
    $second = $this->scheduler->claimDue(10, $this->now);

    expect($first)->toHaveCount(3)->and($second)->toBeEmpty();
});

it('moves the next probe forward by the interval within the jitter bounds', function (): void {
    $monitor = InstallationMonitor::factory()->create(['next_probe_at' => null, 'probe_interval_seconds' => 300]);

    $this->scheduler->claimDue(10, $this->now);

    $seconds = $monitor->fresh()->next_probe_at->getTimestamp() - $this->now->getTimestamp();

    expect($seconds)->toBeGreaterThanOrEqual(270)->and($seconds)->toBeLessThanOrEqual(330);
});

it('applies the limit', function (): void {
    InstallationMonitor::factory()->count(5)->create(['next_probe_at' => null]);

    expect($this->scheduler->claimDue(2, $this->now))->toHaveCount(2)
        ->and($this->scheduler->claimDue(10, $this->now))->toHaveCount(3);
});

it('uses the short retry interval while a verdict is being confirmed', function (): void {
    $limits = new Thresholds(probeIntervalSeconds: 60, retryIntervalSeconds: 20);

    expect($this->scheduler->nextAfterProbe($limits, true, $this->now)->getTimestamp())->toBe($this->now->getTimestamp() + 20);

    $regular = $this->scheduler->nextAfterProbe($limits, false, $this->now)->getTimestamp() - $this->now->getTimestamp();

    expect($regular)->toBeGreaterThanOrEqual(54)->and($regular)->toBeLessThanOrEqual(66);
});
