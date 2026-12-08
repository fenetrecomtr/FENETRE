<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentStatus;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

it('creates a monitor with a ULID public id and the pending default state', function (): void {
    $monitor = InstallationMonitor::factory()->create()->fresh();

    expect(Str::isUlid($monitor->public_id))->toBeTrue()
        ->and($monitor->state)->toBe(HealthState::Pending)
        ->and($monitor->getRouteKeyName())->toBe('public_id')
        ->and($monitor->probe_enabled)->toBeTrue()
        ->and($monitor->consecutive_failures)->toBe(0);
});

it('allows exactly one monitor per installation', function (): void {
    $monitor = InstallationMonitor::factory()->create();

    expect(fn () => InstallationMonitor::query()->forceCreate(['installation_id' => $monitor->installation_id]))
        ->toThrow(QueryException::class);
});

it('links the monitor to its installation including soft-deleted ones', function (): void {
    $monitor = InstallationMonitor::factory()->create();

    $monitor->installation->delete();

    expect(Installation::query()->find($monitor->installation_id))->toBeNull()
        ->and($monitor->fresh()->installation)->not->toBeNull();
});

it('keeps the state cache out of mass assignment', function (): void {
    $monitor = new InstallationMonitor([
        'installation_id' => 1,
        'is_enabled' => false,
        'state' => 'down',
        'health' => 'down',
        'consecutive_failures' => 9,
        'last_signal_at' => now(),
        'open_incident_id' => 5,
        'heartbeat_token_hash' => str_repeat('a', 64),
    ]);

    expect($monitor->is_enabled)->toBeFalse()
        ->and($monitor->state)->toBe(HealthState::Pending)
        ->and($monitor->health)->toBeNull()
        ->and($monitor->consecutive_failures)->toBeNull()
        ->and($monitor->open_incident_id)->toBeNull()
        ->and($monitor->heartbeat_token_hash)->toBeNull();
});

it('soft deletes monitors but never incidents', function (): void {
    $monitor = InstallationMonitor::factory()->create();
    MonitoringIncident::factory()->for($monitor, 'monitor')->create();

    $monitor->delete();

    expect(InstallationMonitor::query()->find($monitor->id))->toBeNull()
        ->and(InstallationMonitor::withTrashed()->find($monitor->id))->not->toBeNull()
        ->and(MonitoringIncident::query()->count())->toBe(1)
        ->and(method_exists(MonitoringIncident::class, 'bootSoftDeletes'))->toBeFalse();
});

it('enforces at most one unresolved incident per monitor in the database', function (): void {
    $monitor = InstallationMonitor::factory()->create();
    MonitoringIncident::factory()->for($monitor, 'monitor')->create();

    expect(fn () => MonitoringIncident::factory()->for($monitor, 'monitor')->acknowledged()->create())
        ->toThrow(QueryException::class);

    // Çözülmüş olaylar sınırlamaya girmez: aynı izleyicide sınırsız geçmiş olay olabilir.
    MonitoringIncident::factory()->for($monitor, 'monitor')->resolved()->count(3)->create();

    expect($monitor->incidents()->count())->toBe(4)
        ->and($monitor->incidents()->where('status', IncidentStatus::Resolved)->count())->toBe(3);
});

it('refuses to delete an installation that still has a monitor', function (): void {
    $monitor = InstallationMonitor::factory()->create();

    expect(fn () => Installation::query()->whereKey($monitor->installation_id)->forceDelete())->toThrow(QueryException::class);
});

it('exposes states through factory shortcuts', function (): void {
    expect(InstallationMonitor::factory()->down()->create()->state)->toBe(HealthState::Down)
        ->and(InstallationMonitor::factory()->stale()->create()->state)->toBe(HealthState::Stale)
        ->and(InstallationMonitor::factory()->flapping()->create()->is_flapping)->toBeTrue()
        ->and(InstallationMonitor::factory()->passiveOnly()->create()->probe_enabled)->toBeFalse()
        ->and(InstallationMonitor::factory()->paused()->create()->is_enabled)->toBeFalse();
});
