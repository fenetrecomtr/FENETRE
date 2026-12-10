<?php

use App\Auth\Permission;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentUpdateKind;
use App\Filament\Resources\Monitoring\Incidents\Pages\ListIncidents;
use App\Filament\Resources\Monitoring\Incidents\Pages\ViewIncident;
use App\Filament\Resources\Monitoring\MaintenanceWindows\Pages\CreateMaintenanceWindow;
use App\Filament\Resources\Monitoring\MaintenanceWindows\Pages\ListMaintenanceWindows;
use App\Models\Customer;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->owner()->create());
    $customer = Customer::create(['type' => 'organization', 'name' => 'Olay A.Ş.', 'locale' => 'tr']);
    $installation = $customer->installations()->create(['label' => 'Olay Kurulumu', 'domain' => 'olay.example.com']);
    $this->monitor = InstallationMonitor::factory()->down()->create(['installation_id' => $installation->id]);
});

describe('incidents', function () {
    it('splits incidents into open, acknowledged and resolved tabs', function () {
        $open = MonitoringIncident::factory()->for($this->monitor, 'monitor')->create();
        $resolved = MonitoringIncident::factory()->resolved()->for($this->monitor, 'monitor')->create();

        Livewire::test(ListIncidents::class)
            ->set('activeTab', IncidentStatus::Open->value)
            ->assertCanSeeTableRecords([$open])
            ->assertCanNotSeeTableRecords([$resolved])
            ->set('activeTab', IncidentStatus::Resolved->value)
            ->assertCanSeeTableRecords([$resolved])
            ->assertCanNotSeeTableRecords([$open]);
    });

    it('acknowledges, annotates and resolves an incident with an audit trail', function () {
        $incident = MonitoringIncident::factory()->for($this->monitor, 'monitor')->create();

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])
            ->callAction('acknowledge');
        expect($incident->refresh()->status)->toBe(IncidentStatus::Acknowledged);

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])
            ->callAction('addUpdate', ['kind' => 'identified', 'body' => 'Sunucu yeniden başlatılıyor.']);
        $update = $incident->updates()->sole();
        expect($update->kind)->toBe(IncidentUpdateKind::Identified)
            ->and($update->body)->toBe('Sunucu yeniden başlatılıyor.');

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])
            ->callAction('resolveManually', ['note' => 'Elle çözüldü.']);
        expect($incident->refresh()->status)->toBe(IncidentStatus::Resolved);
    });

    it('requires a note to resolve manually', function () {
        $incident = MonitoringIncident::factory()->for($this->monitor, 'monitor')->create();

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])
            ->callAction('resolveManually', ['note' => ''])
            ->assertHasActionErrors(['note' => 'required']);
    });

    it('hides incident actions from read-only roles', function () {
        $this->actingAs(User::factory()->viewer()->create());
        $incident = MonitoringIncident::factory()->for($this->monitor, 'monitor')->create();

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])
            ->assertActionHidden('acknowledge')
            ->assertActionHidden('resolveManually');
    });
});

describe('maintenance windows', function () {
    it('creates a one-time window for selected monitors', function () {
        Livewire::test(CreateMaintenanceWindow::class)
            ->fillForm([
                'title' => 'Sunucu Güncellemesi',
                'applies_to_all' => 0,
                'monitors' => [$this->monitor->id],
                'starts_at' => now()->addDay()->toDateTimeString(),
                'duration_minutes' => 90,
                'timezone' => 'Europe/Istanbul',
                'recurrence' => 'none',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $window = MaintenanceWindow::query()->where('title', 'Sunucu Güncellemesi')->sole();

        expect($window->monitors->modelKeys())->toBe([$this->monitor->id])
            ->and($window->duration_minutes)->toBe(90);
    });

    it('rejects a one-time window that is entirely in the past', function () {
        Livewire::test(CreateMaintenanceWindow::class)
            ->fillForm(['title' => 'Geçmiş', 'applies_to_all' => 1, 'starts_at' => now()->subDays(3)->toDateTimeString(), 'duration_minutes' => 60, 'timezone' => 'UTC', 'recurrence' => 'none'])
            ->call('create')
            ->assertHasFormErrors(['starts_at']);
    });

    it('rejects a duration over seven days', function () {
        Livewire::test(CreateMaintenanceWindow::class)
            ->fillForm(['title' => 'Uzun', 'applies_to_all' => 1, 'starts_at' => now()->addDay()->toDateTimeString(), 'duration_minutes' => 20000, 'timezone' => 'UTC', 'recurrence' => 'none'])
            ->call('create')
            ->assertHasFormErrors(['duration_minutes']);
    });

    it('ends an active one-time window now and cancels a future one', function () {
        $active = MaintenanceWindow::factory()->activeNow()->create(['title' => 'Aktif']);
        $future = MaintenanceWindow::factory()->create(['title' => 'Gelecek', 'starts_at' => now()->addDays(2)]);

        Livewire::test(ListMaintenanceWindows::class)->callAction(TestAction::make('endNow')->table($active));
        expect($active->refresh()->starts_at->addMinutes($active->duration_minutes)->lte(now()->addMinute()))->toBeTrue();

        Livewire::test(ListMaintenanceWindows::class)->callAction(TestAction::make('cancelWindow')->table($future));
        expect($future->refresh()->is_active)->toBeFalse();
    });

    it('hides window creation from roles without the manage permission', function () {
        $this->actingAs(User::factory()->support()->create());

        $this->get('/admin/maintenance-windows/create')->assertForbidden();
    });

    it('drops the public fields sent by a user without the publish permission', function () {
        $this->actingAs(User::factory()->admin()->create());
        Gate::define(Permission::IncidentsPublish->value, fn (): bool => false);

        Livewire::test(CreateMaintenanceWindow::class)
            ->fillForm(['title' => 'Gizli Bakım', 'applies_to_all' => 1, 'starts_at' => now()->addDay()->toDateTimeString(), 'duration_minutes' => 30, 'timezone' => 'UTC', 'recurrence' => 'none'])
            ->set('data.is_public', true)
            ->call('create')
            ->assertHasNoFormErrors();

        expect(MaintenanceWindow::query()->where('title', 'Gizli Bakım')->sole()->is_public)->toBeFalse();
    });
});
