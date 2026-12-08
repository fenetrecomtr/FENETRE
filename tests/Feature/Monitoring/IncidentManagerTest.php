<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentType;
use App\Enums\Monitoring\IncidentUpdateKind;
use App\Enums\Monitoring\StateReason;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\User;
use App\Services\Monitoring\Incidents\IncidentManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

beforeEach(function (): void {
    Date::setTestNow('2026-12-03 12:00:00');
    $this->manager = new IncidentManager;
    $this->monitor = InstallationMonitor::factory()->down()->create();
});

it('opens an incident and links it to the monitor', function (): void {
    $incident = $this->manager->open($this->monitor, HealthState::Down, StateReason::Timeout);

    expect($incident->status)->toBe(IncidentStatus::Open)
        ->and($incident->type)->toBe(IncidentType::Down)
        ->and($incident->peak_state)->toBe(HealthState::Down)
        ->and($incident->root_cause)->toBe(StateReason::Timeout)
        ->and($incident->started_at->toDateTimeString())->toBe('2026-12-03 12:00:00')
        ->and($this->monitor->fresh()->open_incident_id)->toBe($incident->id);
});

it('maps the opening state to the incident type', function (HealthState $state, IncidentType $type): void {
    $monitor = InstallationMonitor::factory()->create();

    expect($this->manager->open($monitor, $state)->type)->toBe($type);
})->with(fn (): array => [
    'degraded' => [HealthState::Degraded, IncidentType::Degraded],
    'stale' => [HealthState::Stale, IncidentType::Stale],
    'flapping' => [HealthState::Flapping, IncidentType::Flapping],
    'down' => [HealthState::Down, IncidentType::Down],
]);

it('keeps a single open incident and raises its peak state when things get worse', function (): void {
    $first = $this->manager->open($this->monitor, HealthState::Degraded);
    $worse = $this->manager->open($this->monitor, HealthState::Down);
    $better = $this->manager->open($this->monitor, HealthState::Stale);

    expect($worse->is($first))->toBeTrue()
        ->and($better->is($first))->toBeTrue()
        ->and($first->fresh()->peak_state)->toBe(HealthState::Down)
        ->and($this->monitor->incidents()->count())->toBe(1);
});

it('never lowers the peak state', function (): void {
    $incident = $this->manager->open($this->monitor, HealthState::Down);

    $this->manager->escalate($incident, HealthState::Degraded);

    expect($incident->fresh()->peak_state)->toBe(HealthState::Down);
});

it('acknowledges an incident once and records who did it', function (): void {
    $user = User::factory()->admin()->create();
    $incident = $this->manager->open($this->monitor, HealthState::Down);

    $this->manager->acknowledge($incident, $user);
    $again = $this->manager->acknowledge($incident->fresh(), User::factory()->admin()->create());

    expect($again->status)->toBe(IncidentStatus::Acknowledged)
        ->and($again->acknowledged_by)->toBe($user->id)
        ->and($again->acknowledged_at->toDateTimeString())->toBe('2026-12-03 12:00:00');
});

it('resolves an incident, stores the duration and frees the monitor for a new incident', function (): void {
    $incident = $this->manager->open($this->monitor, HealthState::Down);

    $resolved = $this->manager->resolve($incident, IncidentResolveReason::Recovered, at: CarbonImmutable::parse('2026-12-03 12:10:30'));

    expect($resolved->status)->toBe(IncidentStatus::Resolved)
        ->and($resolved->duration_seconds)->toBe(630)
        ->and($resolved->resolve_reason)->toBe(IncidentResolveReason::Recovered)
        ->and($this->monitor->fresh()->open_incident_id)->toBeNull();

    $next = $this->manager->open($this->monitor, HealthState::Down);

    expect($next->is($incident))->toBeFalse()->and($this->monitor->incidents()->count())->toBe(2);
});

it('treats resolving twice as a no-op', function (): void {
    $incident = $this->manager->open($this->monitor, HealthState::Down);
    $this->manager->resolve($incident, IncidentResolveReason::Recovered, at: CarbonImmutable::parse('2026-12-03 12:05:00'));

    $again = $this->manager->resolve($incident->fresh(), IncidentResolveReason::Manual, at: CarbonImmutable::parse('2026-12-03 13:00:00'));

    expect($again->resolve_reason)->toBe(IncidentResolveReason::Recovered)->and($again->duration_seconds)->toBe(300);
});

it('refuses to acknowledge a resolved incident', function (): void {
    $incident = $this->manager->open($this->monitor, HealthState::Down);
    $this->manager->resolve($incident, IncidentResolveReason::Manual);

    expect(fn () => $this->manager->acknowledge($incident->fresh()))->toThrow(DomainException::class);
});

it('resolves the open incident of a monitor with the given reason', function (): void {
    $this->manager->open($this->monitor, HealthState::Down);

    $resolved = $this->manager->resolveOpenFor($this->monitor, IncidentResolveReason::InstallationRemoved);

    expect($resolved?->resolve_reason)->toBe(IncidentResolveReason::InstallationRemoved)
        ->and($this->manager->resolveOpenFor($this->monitor, IncidentResolveReason::InstallationRemoved))->toBeNull();
});

it('opens a manual incident once and returns the existing one afterwards', function (): void {
    $user = User::factory()->admin()->create();

    $manual = $this->manager->openManual($this->monitor, $user, ['tr' => 'Müşteri bildirdi']);
    $again = $this->manager->openManual($this->monitor, $user);

    expect($manual->type)->toBe(IncidentType::Manual)
        ->and($again->is($manual))->toBeTrue()
        ->and($manual->updates()->count())->toBe(1)
        ->and($manual->updates()->first()->kind)->toBe(IncidentUpdateKind::Investigating);
});

it('builds an update chain with translatable bodies', function (): void {
    $incident = $this->manager->open($this->monitor, HealthState::Down);

    $this->manager->addUpdate($incident, IncidentUpdateKind::Investigating, ['tr' => 'İnceleniyor', 'en' => 'Investigating']);
    $this->manager->addUpdate($incident, IncidentUpdateKind::Identified, ['en' => 'Disk full']);

    $updates = $incident->updates()->orderBy('id')->get();

    expect($updates)->toHaveCount(2)
        ->and($updates[0]->getTranslation('body', 'en'))->toBe('Investigating')
        ->and($updates[0]->getTranslation('body', 'tr'))->toBe('İnceleniyor')
        ->and($updates[1]->kind)->toBe(IncidentUpdateKind::Identified);
});

it('requires every supported language for a public update', function (): void {
    $incident = $this->manager->open($this->monitor, HealthState::Down);

    expect(fn () => $this->manager->addUpdate($incident, IncidentUpdateKind::Monitoring, ['tr' => 'İzleniyor'], public: true))
        ->toThrow(InvalidArgumentException::class);

    $all = array_fill_keys(array_keys(config('locales.supported')), 'ok');
    $update = $this->manager->addUpdate($incident, IncidentUpdateKind::Monitoring, $all, public: true);

    expect($update->is_public)->toBeTrue();
});

it('rejects an update without any text', function (): void {
    $incident = $this->manager->open($this->monitor, HealthState::Down);

    expect(fn () => $this->manager->addUpdate($incident, IncidentUpdateKind::Note, ['tr' => '  ', 'en' => '']))
        ->toThrow(InvalidArgumentException::class);
});
