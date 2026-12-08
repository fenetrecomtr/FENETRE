<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\MonitorSource;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\InstallationSeen;
use App\Models\Installation;
use App\Models\LicenseActivation;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Passive\ActivationReconciler;
use App\Services\Monitoring\Passive\PassiveSignalRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/EngineFixtures.php';

beforeEach(function (): void {
    $this->now = CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
    Date::setTestNow($this->now);
});

it('records a passive signal from the installation seen event', function (): void {
    $monitor = EngineFixtures::monitor();

    InstallationSeen::dispatch($monitor->installation, 'check', '3.0.0', 'ok', $this->now);

    $fresh = $monitor->fresh();
    expect($fresh->last_passive_at->equalTo($this->now))->toBeTrue()
        ->and($fresh->last_signal_at->equalTo($this->now))->toBeTrue()
        ->and($fresh->reported_version)->toBe('3.0.0')
        ->and($fresh->source)->toBe(MonitorSource::License);
});

it('throttles repeated signals to one per minute but always accepts a new version', function (): void {
    $monitor = EngineFixtures::monitor();
    $recorder = app(PassiveSignalRecorder::class);

    expect($recorder->record($monitor->installation, 'check', '1.0.0', $this->now))->toBeTrue()
        ->and($recorder->record($monitor->installation, 'check', '1.0.0', $this->now->addSeconds(20)))->toBeFalse()
        ->and($recorder->record($monitor->installation, 'check', '1.1.0', $this->now->addSeconds(30)))->toBeTrue()
        ->and($recorder->record($monitor->installation, 'check', '1.1.0', $this->now->addSeconds(100)))->toBeTrue()
        ->and($monitor->fresh()->reported_version)->toBe('1.1.0');
});

it('creates the missing monitor when an installation reports in', function (): void {
    $monitor = EngineFixtures::monitor();
    $installation = $monitor->installation;
    $monitor->forceDelete();

    app(PassiveSignalRecorder::class)->record($installation, 'check', null, $this->now);

    expect(InstallationMonitor::query()->where('installation_id', $installation->id)->count())->toBe(1);
});

it('ignores signals for deleted installations', function (): void {
    $monitor = EngineFixtures::monitor();
    $installation = $monitor->installation;
    $installation->delete();

    expect(app(PassiveSignalRecorder::class)->record($installation, 'check', null, $this->now))->toBeFalse()
        ->and(InstallationMonitor::query()->count())->toBe(0);
});

it('never lets a monitoring failure break the license response', function (): void {
    $unsaved = new Installation(['label' => 'Unsaved', 'domain' => 'unsaved.example.org']);

    expect(fn () => InstallationSeen::dispatch($unsaved, 'check', null, 'ok', $this->now))->not->toThrow(Throwable::class)
        ->and(InstallationMonitor::query()->count())->toBe(0);
});

it('does not treat a passive signal as proof of health for a probing monitor', function (): void {
    $monitor = EngineFixtures::monitor();

    app(HealthEvaluator::class)->onPassiveSignal($monitor, $this->now);

    expect($monitor->fresh()->state)->toBe(HealthState::Pending)
        ->and($monitor->fresh()->health)->toBeNull();
});

it('reconciles a missed signal from the license activation', function (): void {
    $monitor = EngineFixtures::monitor();
    $activation = LicenseActivation::factory()->create([
        'installation_id' => $monitor->installation_id,
        'last_seen_at' => $this->now->subMinutes(5),
        'reported_version' => '4.2.0',
    ]);

    expect(app(ActivationReconciler::class)->reconcile())->toBe(1)
        ->and($monitor->fresh()->last_passive_at->equalTo($activation->last_seen_at))->toBeTrue()
        ->and($monitor->fresh()->reported_version)->toBe('4.2.0')
        ->and(app(ActivationReconciler::class)->reconcile())->toBe(0);
});

it('skips released activations and activations without an installation when reconciling', function (): void {
    $monitor = EngineFixtures::monitor();
    LicenseActivation::factory()->create(['installation_id' => $monitor->installation_id, 'status' => 'released', 'last_seen_at' => $this->now]);
    LicenseActivation::factory()->create(['installation_id' => null, 'last_seen_at' => $this->now]);

    expect(app(ActivationReconciler::class)->reconcile())->toBe(0)
        ->and($monitor->fresh()->last_passive_at)->toBeNull();
});

it('ends up down with a suspected blocked probe when passive signals keep arriving', function (): void {
    $monitor = EngineFixtures::monitor();
    $evaluator = app(HealthEvaluator::class);

    $evaluator->onPassiveSignal($monitor, $this->now);

    foreach (['ok', 'fail', 'fail', 'fail'] as $index => $step) {
        $at = $this->now->addMinutes($index + 1);
        Date::setTestNow($at);
        $evaluator->onProbe($monitor->fresh(), $step === 'ok' ? EngineFixtures::ok($at) : EngineFixtures::fail($at));
    }

    expect($monitor->fresh()->state)->toBe(HealthState::Down)
        ->and($monitor->fresh()->state_reason)->toBe(StateReason::ProbeBlockedSuspected);
});
