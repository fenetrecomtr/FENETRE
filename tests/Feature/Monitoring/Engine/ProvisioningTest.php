<?php

use App\Enums\CustomerType;
use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\MonitorSource;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Services\Monitoring\Engine\MonitorProvisioner;
use App\Services\Monitoring\Incidents\IncidentManager;
use Illuminate\Support\Facades\Artisan;

function newInstallation(?string $domain = 'customer.example.org'): Installation
{
    $customer = Customer::query()->create(['type' => CustomerType::Organization, 'name' => 'Example Org', 'locale' => config('locales.default')]);

    return $customer->installations()->create(['label' => 'Main', 'domain' => $domain]);
}

it('creates the monitor right away by default and skips it only when provisioning on create is disabled', function (): void {
    newInstallation();

    expect(InstallationMonitor::query()->count())->toBe(1);

    config(['monitoring.provision_on_create' => false]);
    InstallationMonitor::query()->delete();
    newInstallation('second.example.org');

    expect(InstallationMonitor::query()->count())->toBe(0);
});

it('creates exactly one monitor per installation when provisioning on create is enabled', function (): void {
    config(['monitoring.provision_on_create' => true]);

    $installation = newInstallation();
    app(MonitorProvisioner::class)->ensureFor($installation);
    app(MonitorProvisioner::class)->ensureFor($installation);

    $monitor = InstallationMonitor::query()->sole();

    expect($monitor->installation_id)->toBe($installation->id)
        ->and($monitor->source)->toBe(MonitorSource::Manual)
        ->and($monitor->probe_enabled)->toBeTrue()
        ->and($monitor->state)->toBe(HealthState::Pending)
        ->and($monitor->next_probe_at)->not->toBeNull();
});

it('starts passive-only when the installation has no domain', function (): void {
    $monitor = app(MonitorProvisioner::class)->ensureFor(newInstallation(null));

    expect($monitor->probe_enabled)->toBeFalse();
});

it('re-derives the probe target and forgets the old verdict when the domain changes', function (): void {
    config(['monitoring.provision_on_create' => true]);
    $installation = newInstallation();
    $monitor = InstallationMonitor::query()->sole();
    $monitor->forceFill(['state' => HealthState::Down, 'health' => HealthState::Down, 'consecutive_failures' => 3, 'last_passive_at' => now()])->save();
    app(IncidentManager::class)->open($monitor->fresh(), HealthState::Down);

    $installation->update(['domain' => 'moved.example.org']);

    $fresh = $monitor->fresh();
    expect($fresh->state)->toBe(HealthState::Pending)
        ->and($fresh->health)->toBeNull()
        ->and($fresh->consecutive_failures)->toBe(0)
        ->and($fresh->open_incident_id)->toBeNull()
        ->and($fresh->last_signal_at?->equalTo($fresh->last_passive_at))->toBeTrue()
        ->and(MonitoringIncident::query()->sole()->resolve_reason)->toBe(IncidentResolveReason::Manual);
});

it('turns probing off when the domain is removed and on again when it returns', function (): void {
    config(['monitoring.provision_on_create' => true]);
    $installation = newInstallation();

    $installation->update(['domain' => null]);
    expect(InstallationMonitor::query()->sole()->probe_enabled)->toBeFalse();

    $installation->update(['domain' => 'back.example.org']);
    expect(InstallationMonitor::query()->sole()->probe_enabled)->toBeTrue();
});

it('soft deletes the monitor with the installation, closes its incident and restores it with it', function (): void {
    config(['monitoring.provision_on_create' => true]);
    $installation = newInstallation();
    $monitor = InstallationMonitor::query()->sole();
    $monitor->forceFill(['state' => HealthState::Down, 'health' => HealthState::Down])->save();
    app(IncidentManager::class)->open($monitor->fresh(), HealthState::Down);

    $installation->delete();

    expect(InstallationMonitor::query()->count())->toBe(0)
        ->and(InstallationMonitor::onlyTrashed()->count())->toBe(1)
        ->and(MonitoringIncident::query()->sole()->resolve_reason)->toBe(IncidentResolveReason::InstallationRemoved);

    $installation->restore();

    expect(InstallationMonitor::query()->count())->toBe(1)
        ->and(InstallationMonitor::query()->sole()->id)->toBe($monitor->id);
});

it('adds only the missing monitors when syncing installations', function (): void {
    config(['monitoring.provision_on_create' => false]);
    $withMonitor = newInstallation('has.example.org');
    app(MonitorProvisioner::class)->ensureFor($withMonitor);
    newInstallation('missing-one.example.org');
    newInstallation('missing-two.example.org');

    expect(app(MonitorProvisioner::class)->syncAll())->toBe(2)
        ->and(app(MonitorProvisioner::class)->syncAll())->toBe(0)
        ->and(InstallationMonitor::query()->count())->toBe(3);

    newInstallation('missing-three.example.org');

    Artisan::call('monitoring:sync-installations');

    expect(InstallationMonitor::query()->count())->toBe(4);
});

it('brings back a trashed monitor instead of duplicating it', function (): void {
    $installation = newInstallation();
    $monitor = app(MonitorProvisioner::class)->ensureFor($installation);
    $monitor->delete();

    $again = app(MonitorProvisioner::class)->ensureFor($installation);

    expect($again->id)->toBe($monitor->id)->and($again->trashed())->toBeFalse();
});
