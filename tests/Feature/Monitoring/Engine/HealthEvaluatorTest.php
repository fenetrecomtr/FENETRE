<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentType;
use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Enums\Monitoring\StateReason;
use App\Events\Monitoring\IncidentOpened;
use App\Events\Monitoring\IncidentResolved;
use App\Events\Monitoring\MonitorStateChanged;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\ProbeResult;
use App\Models\Monitoring\StateChange;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Probe\ProbeResultDto;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/EngineFixtures.php';

beforeEach(function (): void {
    $this->clock = CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
    Date::setTestNow($this->clock);
    $this->evaluator = app(HealthEvaluator::class);
    $this->monitor = EngineFixtures::monitor();
    Event::fake([MonitorStateChanged::class, IncidentOpened::class, IncidentResolved::class]);
});

/** Sonuçları birer dakika arayla izleyiciye işler ("ok" ya da "fail" metinleri). */
function feedProbes(object $test, array $steps): void
{
    foreach ($steps as $step) {
        Date::setTestNow($test->clock);
        $result = match ($step) {
            'fail' => EngineFixtures::fail($test->clock),
            'slow' => new ProbeResultDto(ProbeOutcome::Slow, $test->clock, httpStatus: 200, latencyMs: 2500),
            default => EngineFixtures::ok($test->clock),
        };
        $test->evaluator->onProbe($test->monitor->fresh(), $result);
        $test->clock = $test->clock->addMinute();
    }
}

it('moves a new monitor from pending to up on the first successful probe', function (): void {
    feedProbes($this, ['ok']);

    $monitor = $this->monitor->fresh();

    expect($monitor->state)->toBe(HealthState::Up)
        ->and($monitor->health)->toBe(HealthState::Up)
        ->and($monitor->state_reason)->toBe(StateReason::Healthy)
        ->and($monitor->last_probe_ok_at)->not->toBeNull()
        ->and($monitor->last_signal_at->equalTo($this->clock->subMinute()))->toBeTrue()
        ->and(ProbeResult::query()->count())->toBe(1)
        ->and(MonitoringIncident::query()->count())->toBe(0);

    $change = StateChange::query()->sole();
    expect($change->from_state)->toBe(HealthState::Pending)->and($change->to_state)->toBe(HealthState::Up);
});

it('needs three consecutive failures to go down and retries quickly in between', function (): void {
    feedProbes($this, ['ok', 'fail']);

    $afterOne = $this->monitor->fresh();
    $retryIn = $afterOne->next_probe_at->getTimestamp() - $afterOne->last_probe_at->getTimestamp();

    expect($afterOne->state)->toBe(HealthState::Up)
        ->and($afterOne->consecutive_failures)->toBe(1)
        ->and($retryIn)->toBe(20);

    feedProbes($this, ['fail', 'fail']);

    $down = $this->monitor->fresh();

    expect($down->state)->toBe(HealthState::Down)
        ->and($down->health)->toBe(HealthState::Down)
        ->and($down->state_reason)->toBe(StateReason::ConnectionFailed)
        ->and($down->consecutive_failures)->toBe(3)
        ->and($down->open_incident_id)->not->toBeNull();

    $incident = MonitoringIncident::query()->sole();
    // İkinci hatada aralıklı hata eşiği aşılır (yavaşlayan); olay orada açılır, kapalıya geçince kötüleşir.
    expect($incident->type)->toBe(IncidentType::Degraded)
        ->and($incident->peak_state)->toBe(HealthState::Down)
        ->and($incident->status)->toBe(IncidentStatus::Open)
        ->and(StateChange::query()->where('to_state', 'down')->sole()->incident_id)->toBe($incident->id);

    Event::assertDispatchedTimes(IncidentOpened::class, 1);
    Event::assertDispatched(MonitorStateChanged::class, fn (MonitorStateChanged $e): bool => $e->to === HealthState::Down && $e->from === HealthState::Degraded);
});

it('keeps a brand new monitor pending through the first failures', function (): void {
    feedProbes($this, ['fail', 'fail']);

    expect($this->monitor->fresh()->state)->toBe(HealthState::Pending);

    feedProbes($this, ['fail']);

    expect($this->monitor->fresh()->state)->toBe(HealthState::Down);
});

it('recovers after two successes and resolves the incident', function (): void {
    feedProbes($this, ['ok', 'fail', 'fail', 'fail', 'ok']);

    $stillDown = $this->monitor->fresh();
    expect($stillDown->state)->toBe(HealthState::Down)
        ->and($stillDown->next_probe_at->getTimestamp() - $stillDown->last_probe_at->getTimestamp())->toBe(20);

    feedProbes($this, ['ok']);

    $incident = MonitoringIncident::query()->sole();

    expect($this->monitor->fresh()->state)->toBe(HealthState::Up)
        ->and($this->monitor->fresh()->open_incident_id)->toBeNull()
        ->and($incident->status)->toBe(IncidentStatus::Resolved)
        ->and($incident->resolve_reason)->toBe(IncidentResolveReason::Recovered)
        ->and($incident->duration_seconds)->toBe(180);

    Event::assertDispatchedTimes(IncidentResolved::class, 1);
});

it('degrades on repeated slow responses and recovers only after sustained good ones', function (): void {
    feedProbes($this, ['ok', 'slow', 'slow', 'slow']);

    expect($this->monitor->fresh()->state)->toBe(HealthState::Degraded)
        ->and($this->monitor->fresh()->state_reason)->toBe(StateReason::SlowResponse)
        ->and(MonitoringIncident::query()->sole()->type)->toBe(IncidentType::Degraded);

    feedProbes($this, ['ok', 'ok']);
    expect($this->monitor->fresh()->state)->toBe(HealthState::Degraded);

    feedProbes($this, ['ok']);
    expect($this->monitor->fresh()->state)->toBe(HealthState::Up)
        ->and(MonitoringIncident::query()->sole()->status)->toBe(IncidentStatus::Resolved);
});

it('detects flapping without announcing every up and down, then settles', function (): void {
    // Her başarısızlığın arasına başarı koyarak dalgalanma kurulur.
    feedProbes($this, ['ok', 'ok', 'fail', 'ok', 'fail', 'ok', 'fail', 'ok', 'fail', 'ok', 'fail', 'ok', 'fail', 'ok']);

    $flapping = $this->monitor->fresh();

    expect($flapping->state)->toBe(HealthState::Flapping)
        ->and($flapping->is_flapping)->toBeTrue()
        ->and($flapping->flap_score)->toBeGreaterThanOrEqual(50)
        ->and($flapping->flapping_since)->not->toBeNull();

    $incident = MonitoringIncident::query()->where('monitor_id', $flapping->id)->sole();
    expect($incident->peak_state)->toBe(HealthState::Flapping)->and($incident->status)->toBe(IncidentStatus::Open);

    $states = StateChange::query()->where('monitor_id', $flapping->id)->orderBy('id')->pluck('to_state')->map->value->all();
    expect($states)->not->toContain('down');

    feedProbes($this, array_fill(0, 25, 'ok'));

    $settled = $this->monitor->fresh();
    expect($settled->state)->toBe(HealthState::Up)
        ->and($settled->is_flapping)->toBeFalse()
        ->and($settled->flapping_since)->toBeNull()
        ->and($incident->fresh()->status)->toBe(IncidentStatus::Resolved);
});

it('records probes taken during maintenance but never counts them', function (): void {
    feedProbes($this, ['ok']);
    MaintenanceWindow::factory()->create(['starts_at' => $this->clock->subMinute(), 'duration_minutes' => 30]);

    feedProbes($this, ['fail', 'fail', 'fail', 'fail']);

    $monitor = $this->monitor->fresh();

    expect($monitor->state)->toBe(HealthState::Maintenance)
        ->and($monitor->consecutive_failures)->toBe(0)
        ->and($monitor->open_incident_id)->toBeNull()
        ->and(MonitoringIncident::query()->count())->toBe(0)
        ->and(ProbeResult::query()->where('in_maintenance', true)->count())->toBe(4);
});

it('forgets the old verdict when maintenance ends and re-learns it from live probes', function (): void {
    feedProbes($this, ['ok']);
    $window = MaintenanceWindow::factory()->create(['starts_at' => $this->clock->subMinute(), 'duration_minutes' => 5]);
    feedProbes($this, ['fail', 'fail']);

    expect($this->monitor->fresh()->state)->toBe(HealthState::Maintenance);

    $this->clock = $window->starts_at->toImmutable()->addMinutes(10);
    Date::setTestNow($this->clock);
    $this->evaluator->onTick($this->monitor->fresh(), $this->clock);

    $afterWindow = $this->monitor->fresh();
    expect($afterWindow->state)->toBe(HealthState::Pending)
        ->and($afterWindow->health)->toBeNull()
        ->and($afterWindow->consecutive_failures)->toBe(0);

    feedProbes($this, ['ok']);
    expect($this->monitor->fresh()->state)->toBe(HealthState::Up);
});

it('ignores results of a suspected global outage entirely', function (): void {
    feedProbes($this, ['ok']);

    $this->evaluator->onProbe($this->monitor->fresh(), EngineFixtures::fail($this->clock), ignored: true);

    $monitor = $this->monitor->fresh();
    expect($monitor->consecutive_failures)->toBe(0)->and(ProbeResult::query()->count())->toBe(1);
});

it('discards results for monitors that were paused while the probe was running', function (): void {
    $this->monitor->forceFill(['is_enabled' => false])->save();

    $outcome = $this->evaluator->onProbe($this->monitor->fresh(), EngineFixtures::ok($this->clock));

    expect($outcome)->toBeNull()->and(ProbeResult::query()->count())->toBe(0);
});

it('marks a down monitor with fresh passive signals as probably blocked', function (): void {
    $this->monitor->forceFill(['last_passive_at' => $this->clock, 'last_signal_at' => $this->clock])->save();

    feedProbes($this, ['ok', 'fail', 'fail', 'fail']);

    expect($this->monitor->fresh()->state)->toBe(HealthState::Down)
        ->and($this->monitor->fresh()->state_reason)->toBe(StateReason::ProbeBlockedSuspected);
});

it('stores the failure details of the latest probe', function (): void {
    feedProbes($this, ['ok']);
    $this->evaluator->onProbe($this->monitor->fresh(), EngineFixtures::fail($this->clock->addMinute(), ProbeFailure::Timeout));

    $monitor = $this->monitor->fresh();

    expect($monitor->last_failure_code)->toBe(ProbeFailure::Timeout)
        ->and($monitor->last_latency_ms)->toBeNull()
        ->and(ProbeResult::query()->orderByDesc('id')->first()->failure_code)->toBe(ProbeFailure::Timeout);
});
