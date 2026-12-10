<?php

use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function (): void {
    $this->monitor = InstallationMonitor::factory()->create();
    $this->incident = MonitoringIncident::factory()->for($this->monitor, 'monitor')->create();
    $this->window = MaintenanceWindow::factory()->create();
});

/** Verilen role sahip kullanıcıyı üretir (rol -> yetenek matrisi testleri için). */
function monitoringRoleUser(string $role): User
{
    return User::factory()->{$role}()->create();
}

it('lets every role with monitoring.view read monitors, incidents and maintenance windows', function (string $role, bool $canView): void {
    $user = monitoringRoleUser($role);

    expect($user->can('viewAny', InstallationMonitor::class))->toBe($canView)
        ->and($user->can('view', $this->monitor))->toBe($canView)
        ->and($user->can('viewAny', MonitoringIncident::class))->toBe($canView)
        ->and($user->can('viewAny', MaintenanceWindow::class))->toBe($canView);
})->with([
    'owner' => ['owner', true],
    'admin' => ['admin', true],
    'support' => ['support', true],
    'viewer' => ['viewer', true],
    'editor' => ['editor', false],
]);

it('limits monitor and maintenance management to admins and owners', function (string $role, bool $canManage): void {
    $user = monitoringRoleUser($role);

    expect($user->can('create', InstallationMonitor::class))->toBe($canManage)
        ->and($user->can('update', $this->monitor))->toBe($canManage)
        ->and($user->can('create', MaintenanceWindow::class))->toBe($canManage)
        ->and($user->can('update', $this->window))->toBe($canManage)
        ->and($user->can('delete', $this->window))->toBe($canManage);
})->with([
    'owner' => ['owner', true],
    'admin' => ['admin', true],
    'editor' => ['editor', false],
    'support' => ['support', false],
    'viewer' => ['viewer', false],
]);

it('lets support acknowledge and annotate incidents but not manage monitors', function (string $role, bool $canManageIncidents): void {
    $user = monitoringRoleUser($role);

    expect($user->can('create', MonitoringIncident::class))->toBe($canManageIncidents)
        ->and($user->can('update', $this->incident))->toBe($canManageIncidents);
})->with([
    'owner' => ['owner', true],
    'admin' => ['admin', true],
    'support' => ['support', true],
    'editor' => ['editor', false],
    'viewer' => ['viewer', false],
]);

it('gives delete, restore and the heartbeat token only to roles holding the critical permissions', function (string $role, bool $allowed): void {
    $user = monitoringRoleUser($role);

    expect($user->can('delete', $this->monitor))->toBe($allowed)
        ->and($user->can('restore', $this->monitor))->toBe($allowed)
        ->and($user->can('manageHeartbeatToken', $this->monitor))->toBe($allowed)
        ->and($user->can('publish', $this->incident))->toBe($allowed)
        ->and($user->can('export', InstallationMonitor::class))->toBe($allowed);
})->with([
    'owner' => ['owner', true],
    'admin' => ['admin', true],
    'editor' => ['editor', false],
    'support' => ['support', false],
    'viewer' => ['viewer', false],
]);

it('never lets anyone delete an incident or force delete a monitor, the owner included', function (string $role): void {
    $user = monitoringRoleUser($role);

    expect(Gate::forUser($user)->allows('delete', $this->incident))->toBeFalse()
        ->and(Gate::forUser($user)->allows('forceDelete', $this->monitor))->toBeFalse();
})->with(['owner', 'admin', 'editor', 'support', 'viewer']);

it('denies inactive users everything, owners included', function (string $role): void {
    $user = User::factory()->{$role}()->create(['is_active' => false]);

    expect($user->can('viewAny', InstallationMonitor::class))->toBeFalse()
        ->and($user->can('create', InstallationMonitor::class))->toBeFalse()
        ->and($user->can('update', $this->monitor))->toBeFalse()
        ->and($user->can('delete', $this->monitor))->toBeFalse()
        ->and($user->can('manageHeartbeatToken', $this->monitor))->toBeFalse();
})->with(['owner', 'admin', 'viewer']);
