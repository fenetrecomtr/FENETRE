<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentType;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\MonitorStateChanged;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Services\Monitoring\Engine\EngineHealth;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Engine\StaleDetector;
use App\Services\Monitoring\Incidents\IncidentManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/EngineFixtures.php';

beforeEach(function (): void {
    $this->now = CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
    Date::setTestNow($this->now);
    $this->detector = app(StaleDetector::class);
    Event::fake([MonitorStateChanged::class]);
});

it('turns a passive-only monitor up on its first signal, then stale after 36 hours of silence', function (): void {
    $monitor = EngineFixtures::monitor(['probe_enabled' => false]);

    app(HealthEvaluator::class)->onPassiveSignal($monitor, $this->now, '2.4.1');

    expect($monitor->fresh()->state)->toBe(HealthState::Up)
        ->and($monitor->fresh()->reported_version)->toBe('2.4.1');

    $this->detector->sweep($this->now->addHours(35));
    expect($monitor->fresh()->state)->toBe(HealthState::Up);

    $this->detector->sweep($this->now->addHours(37));

    $stale = $monitor->fresh();
    expect($stale->state)->toBe(HealthState::Stale)
        ->and($stale->state_reason)->toBe(StateReason::NoSignal)
        ->and(MonitoringIncident::query()->sole()->type)->toBe(IncidentType::Stale);
});

it('brings a stale monitor back with a fresh signal and closes the incident', function (): void {
    $monitor = EngineFixtures::monitor(['probe_enabled' => false]);
    $evaluator = app(HealthEvaluator::class);
    $evaluator->onPassiveSignal($monitor, $this->now);
    $this->detector->sweep($this->now->addHours(40));

    $evaluator->onPassiveSignal($monitor->fresh(), $this->now->addHours(41));

    expect($monitor->fresh()->state)->toBe(HealthState::Up)
        ->and(MonitoringIncident::query()->sole()->status)->toBe(IncidentStatus::Resolved);
});

it('marks a probing monitor stale after ten minutes without a probe', function (): void {
    $monitor = InstallationMonitor::factory()->up()->create([
        'last_probe_at' => $this->now,
        'last_signal_at' => $this->now,
        'last_passive_at' => $this->now,
    ]);

    $this->detector->sweep($this->now->addMinutes(9));
    expect($monitor->fresh()->state)->toBe(HealthState::Up);

    $this->detector->sweep($this->now->addMinutes(11));
    expect($monitor->fresh()->state)->toBe(HealthState::Stale);
});

it('does not calculate staleness while the engine heartbeat is broken', function (): void {
    $monitor = InstallationMonitor::factory()->up()->create(['last_probe_at' => $this->now, 'last_signal_at' => $this->now]);
    app(EngineHealth::class)->beat($this->now->subMinutes(10));

    $changed = $this->detector->sweep($this->now->addHour());

    expect($changed)->toBe(0)->and($monitor->fresh()->state)->toBe(HealthState::Up);
});

it('escalates to lost contact once after the lost threshold', function (): void {
    $monitor = EngineFixtures::monitor(['probe_enabled' => false]);
    app(HealthEvaluator::class)->onPassiveSignal($monitor, $this->now);

    $this->detector->sweep($this->now->addDays(2));
    expect($monitor->fresh()->state_reason)->toBe(StateReason::NoSignal);

    $this->detector->sweep($this->now->addDays(8));
    expect($monitor->fresh()->state)->toBe(HealthState::Stale)
        ->and($monitor->fresh()->state_reason)->toBe(StateReason::LostContact);

    Event::assertDispatched(MonitorStateChanged::class, fn (MonitorStateChanged $e): bool => $e->isLostContact());

    $this->detector->sweep($this->now->addDays(9));
    Event::assertDispatchedTimes(MonitorStateChanged::class, 3);
});

it('leaves monitors without any signal pending', function (): void {
    $monitor = EngineFixtures::monitor();

    $this->detector->sweep($this->now->addDays(30));

    expect($monitor->fresh()->state)->toBe(HealthState::Pending);
});

it('pauses a disabled monitor and closes its open incident', function (): void {
    $monitor = InstallationMonitor::factory()->down()->create();
    app(IncidentManager::class)->open($monitor, HealthState::Down);

    $monitor->forceFill(['is_enabled' => false])->save();
    $this->detector->sweep($this->now);

    expect($monitor->fresh()->state)->toBe(HealthState::Paused)
        ->and(MonitoringIncident::query()->sole()->resolve_reason?->value)->toBe('monitoring_disabled');
});
