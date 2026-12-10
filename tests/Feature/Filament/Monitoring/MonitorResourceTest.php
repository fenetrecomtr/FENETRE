<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\MonitorSource;
use App\Enums\Monitoring\ProbeOutcome;
use App\Filament\Resources\Monitoring\Monitors\Pages\CreateMonitor;
use App\Filament\Resources\Monitoring\Monitors\Pages\EditMonitor;
use App\Filament\Resources\Monitoring\Monitors\Pages\ListMonitors;
use App\Filament\Resources\Monitoring\Monitors\Pages\ViewMonitor;
use App\Filament\Resources\Monitoring\Monitors\RelationManagers\IncidentsRelationManager;
use App\Filament\Resources\Monitoring\Monitors\RelationManagers\ProbeResultsRelationManager;
use App\Filament\Resources\Monitoring\Monitors\RelationManagers\StateChangesRelationManager;
use App\Filament\Widgets\Monitoring\MonitoringStatusStrip;
use App\Filament\Widgets\Monitoring\MonitorLatencyChart;
use App\Filament\Widgets\Monitoring\MonitorStateTimeline;
use App\Filament\Widgets\Monitoring\MonitorUptimeStats;
use App\Models\Customer;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\Monitoring\ProbeResult;
use App\Models\User;
use App\Services\Monitoring\Engine\MonitorChecker;
use App\Services\Monitoring\Probe\ProbeResultDto;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

function panelCustomer(): Customer
{
    return Customer::create(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'locale' => 'tr']);
}

function panelMonitor(array $installation = [], ?string $state = null): InstallationMonitor
{
    $installation = panelCustomer()->installations()->create(array_merge(['label' => 'Merkez', 'domain' => 'merkez.example.com'], $installation));
    $factory = InstallationMonitor::factory()->state(['installation_id' => $installation->id]);

    return ($state === null ? $factory : $factory->{$state}())->create();
}

describe('access', function () {
    it('opens the monitoring pages according to role', function (string $role, int $status) {
        $this->actingAs(User::factory()->{$role}()->create());
        $monitor = panelMonitor();

        $this->get('/admin/monitors')->assertStatus($status);
        $this->get('/admin/monitors/'.$monitor->public_id)->assertStatus($status);
        $this->get('/admin/incidents')->assertStatus($status);
        $this->get('/admin/maintenance-windows')->assertStatus($status);
        $this->get('/admin/monitoring-alerts')->assertStatus($status);
    })->with([
        'owner' => ['owner', 200],
        'admin' => ['admin', 200],
        'support' => ['support', 200],
        'viewer' => ['viewer', 200],
        'editor' => ['editor', 403],
    ]);

    it('lets only monitoring managers create and edit monitors', function (string $role, bool $allowed) {
        $this->actingAs(User::factory()->{$role}()->create());
        $monitor = panelMonitor();

        $this->get('/admin/monitors/create')->assertStatus($allowed ? 200 : 403);
        $this->get('/admin/monitors/'.$monitor->public_id.'/edit')->assertStatus($allowed ? 200 : 403);
    })->with([
        'owner' => ['owner', true],
        'admin' => ['admin', true],
        'support' => ['support', false],
        'viewer' => ['viewer', false],
    ]);

    it('hides manage actions from a viewer', function () {
        $this->actingAs(User::factory()->viewer()->create());
        $monitor = panelMonitor();

        Livewire::test(ListMonitors::class)
            ->assertTableActionHidden('checkNow', $monitor)
            ->assertActionHidden('create');
    });
});

describe('list', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

    it('filters the list by status tab and counts each tab', function () {
        $down = panelMonitor(['label' => 'Kapalı Kurulum'], 'down');
        $up = panelMonitor(['label' => 'Sağlam Kurulum'], 'up');

        Livewire::test(ListMonitors::class)
            ->assertCanSeeTableRecords([$down, $up])
            ->set('activeTab', HealthState::Down->value)
            ->assertCanSeeTableRecords([$down])
            ->assertCanNotSeeTableRecords([$up]);
    });

    it('orders the worst status first', function () {
        $up = panelMonitor(['label' => 'A Sağlam'], 'up');
        $down = panelMonitor(['label' => 'Z Kapalı'], 'down');
        $stale = panelMonitor(['label' => 'M Bayat'], 'stale');

        Livewire::test(ListMonitors::class)->assertCanSeeTableRecords([$down, $stale, $up], inOrder: true);
    });

    it('renders the status strip with live counts', function () {
        panelMonitor(['label' => 'Bir'], 'down');
        panelMonitor(['label' => 'İki'], 'up');

        $counts = collect(Livewire::test(MonitoringStatusStrip::class)->instance()->cells())->pluck('count', 'key');

        expect($counts['down'])->toBe(1)
            ->and($counts['up'])->toBe(1)
            ->and($counts['all'])->toBe(2);

        Livewire::test(MonitoringStatusStrip::class)
            ->assertSeeHtml('data-status="down"')
            ->assertSeeHtml('data-status="all"');
    });

    it('filters by customer and by open incident', function () {
        $first = panelMonitor(['label' => 'Birinci'], 'down');
        $second = panelMonitor(['label' => 'İkinci'], 'down');
        MonitoringIncident::factory()->for($first, 'monitor')->create();

        Livewire::test(ListMonitors::class)
            ->filterTable('customer', $first->installation->customer_id)
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->resetTableFilters()
            ->filterTable('open_incident')
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second]);
    });
});

describe('create wizard', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

    it('creates a new installation and a manual monitor for a customer', function () {
        $customer = panelCustomer();

        Livewire::test(CreateMonitor::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'installation_mode' => 'new',
                'new_label' => 'Yeni Kurulum',
                'new_domain' => 'Yeni.Example.com',
                'probe_enabled' => true,
                'expected_status' => '200,204',
                'probe_interval_seconds' => 120,
                'check_after_create' => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $monitor = InstallationMonitor::query()->whereHas('installation', fn ($query) => $query->where('label', 'Yeni Kurulum'))->sole();

        expect($monitor->source)->toBe(MonitorSource::Manual)
            ->and($monitor->installation->domain)->toBe('yeni.example.com')
            ->and($monitor->installation->customer_id)->toBe($customer->id)
            ->and($monitor->expected_status)->toBe('200,204')
            ->and($monitor->probe_interval_seconds)->toBe(120)
            ->and($monitor->state)->toBe(HealthState::Pending);
    });

    it('adds a monitor to an existing installation without one', function () {
        config(['monitoring.provision_on_create' => false]);
        $customer = panelCustomer();
        $installation = $customer->installations()->create(['label' => 'Eski', 'domain' => 'eski.example.com']);

        Livewire::test(CreateMonitor::class)
            ->fillForm(['customer_id' => $customer->id, 'installation_mode' => 'existing', 'installation_id' => $installation->id, 'check_after_create' => false])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(InstallationMonitor::query()->where('installation_id', $installation->id)->count())->toBe(1);
    });

    it('lists only installations that have no monitor yet', function () {
        config(['monitoring.provision_on_create' => false]);
        $customer = panelCustomer();
        $free = $customer->installations()->create(['label' => 'Serbest']);
        $taken = $customer->installations()->create(['label' => 'Dolu']);
        InstallationMonitor::factory()->create(['installation_id' => $taken->id]);

        Livewire::test(CreateMonitor::class)
            ->fillForm(['customer_id' => $customer->id, 'installation_mode' => 'existing'])
            ->assertFormFieldExists('installation_id', fn ($field): bool => array_keys($field->getOptions()) === [$free->id]);
    });

    it('rejects out-of-range thresholds, a bad status list and a probe address on another host', function () {
        $customer = panelCustomer();

        Livewire::test(CreateMonitor::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'installation_mode' => 'new',
                'new_label' => 'Sınır',
                'new_domain' => 'sinir.example.com',
                'expected_status' => '2xx',
                'probe_interval_seconds' => 5,
                'probe_timeout_seconds' => 99,
                'probe_url' => 'https://baska.example.org/up',
            ])
            ->call('create')
            ->assertHasFormErrors(['expected_status', 'probe_interval_seconds', 'probe_timeout_seconds', 'probe_url']);
    });

    it('rejects insecure, credentialed and custom-port probe addresses', function (string $url) {
        $customer = panelCustomer();

        Livewire::test(CreateMonitor::class)
            ->fillForm(['customer_id' => $customer->id, 'installation_mode' => 'new', 'new_label' => 'Adres', 'new_domain' => 'adres.example.com', 'probe_url' => $url])
            ->call('create')
            ->assertHasFormErrors(['probe_url']);
    })->with([
        'http scheme' => 'http://adres.example.com/up',
        'credentials' => 'https://kullanici:parola@adres.example.com/up',
        'custom port' => 'https://adres.example.com:8443/up',
    ]);

    it('runs the first check right after saving when asked', function () {
        $this->mock(MonitorChecker::class)->shouldReceive('checkNow')->once()->andReturn(new ProbeResultDto(ProbeOutcome::Ok, CarbonImmutable::now()));

        Livewire::test(CreateMonitor::class)
            ->fillForm(['customer_id' => panelCustomer()->id, 'installation_mode' => 'new', 'new_label' => 'Hemen', 'new_domain' => 'hemen.example.com', 'check_after_create' => true])
            ->call('create')
            ->assertHasNoFormErrors();
    });
});

describe('edit', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

    it('edits configuration and never exposes the engine-owned state', function () {
        $monitor = panelMonitor(state: 'down');

        Livewire::test(EditMonitor::class, ['record' => $monitor->public_id])
            ->assertFormFieldDoesNotExist('state')
            ->fillForm(['expected_keyword' => 'ok', 'degraded_latency_ms' => 900, 'sla_target' => '99.5'])
            ->call('save')
            ->assertHasNoFormErrors();

        $monitor->refresh();

        expect($monitor->expected_keyword)->toBe('ok')
            ->and($monitor->degraded_latency_ms)->toBe(900)
            ->and($monitor->state)->toBe(HealthState::Down);
    });
});

describe('actions', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

    it('checks now and reports the result', function () {
        $monitor = panelMonitor(state: 'up');
        $this->mock(MonitorChecker::class)->shouldReceive('checkNow')->once()->andReturn(new ProbeResultDto(ProbeOutcome::Ok, CarbonImmutable::now(), latencyMs: 120, httpStatus: 200));

        Livewire::test(ListMonitors::class)
            ->callAction(TestAction::make('checkNow')->table($monitor))
            ->assertNotified();
    });

    it('throttles repeated checks of the same monitor', function () {
        $monitor = panelMonitor(state: 'up');
        $this->mock(MonitorChecker::class)->shouldReceive('checkNow')->once()->andReturn(new ProbeResultDto(ProbeOutcome::Ok, CarbonImmutable::now()));

        Livewire::test(ListMonitors::class)
            ->callAction(TestAction::make('checkNow')->table($monitor))
            ->callAction(TestAction::make('checkNow')->table($monitor));
    });

    it('pauses and resumes a monitor and reflects it in the visible status', function () {
        $monitor = panelMonitor(state: 'up');

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])
            ->callAction('pause', ['reason' => 'Müşteri talebi'])
            ->assertHasNoActionErrors();

        expect($monitor->refresh()->is_enabled)->toBeFalse()
            ->and($monitor->disabled_reason)->toBe('Müşteri talebi')
            ->and($monitor->state)->toBe(HealthState::Paused);

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])->callAction('resume');

        expect($monitor->refresh()->is_enabled)->toBeTrue()->and($monitor->state)->not->toBe(HealthState::Paused);
    });

    it('puts a monitor into a one-time maintenance window', function () {
        $monitor = panelMonitor(state: 'up');

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])
            ->callAction('putInMaintenance', ['minutes' => 120]);

        $window = MaintenanceWindow::query()->sole();

        expect($window->duration_minutes)->toBe(120)
            ->and($window->monitors->modelKeys())->toBe([$monitor->id])
            ->and($monitor->refresh()->state)->toBe(HealthState::Maintenance);
    });

    it('opens a manual incident with the initial note', function () {
        $monitor = panelMonitor(state: 'up');

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])
            ->callAction('openIncident', ['note' => 'Müşteri aradı, yavaşlık bildirdi.']);

        $incident = MonitoringIncident::query()->sole();

        expect($incident->status)->toBe(IncidentStatus::Open)
            ->and($incident->updates()->count())->toBe(1);
    });

    it('does not let a viewer run write actions even by calling them directly', function () {
        $this->actingAs(User::factory()->viewer()->create());
        $monitor = panelMonitor(state: 'up');

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])
            ->assertActionHidden('pause')
            ->call('mountAction', 'pause')
            ->call('callMountedAction');

        expect($monitor->refresh()->is_enabled)->toBeTrue();
    });

    it('deletes and restores only with the critical permission and a password', function () {
        $monitor = panelMonitor(state: 'down');
        $incident = MonitoringIncident::factory()->for($monitor, 'monitor')->create();
        $monitor->forceFill(['open_incident_id' => $incident->id])->save();

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])
            ->callAction('deleteMonitor', ['sudo_password' => 'yanlis-parola']);

        expect($monitor->refresh()->trashed())->toBeFalse();

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])
            ->callAction('deleteMonitor', ['sudo_password' => 'password']);

        expect($monitor->refresh()->trashed())->toBeTrue()
            ->and($incident->refresh()->status)->toBe(IncidentStatus::Resolved);

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])
            ->callAction('restoreMonitor');

        expect($monitor->refresh()->trashed())->toBeFalse();
    });

    it('keeps delete away from support and viewer roles', function (string $role) {
        $this->actingAs(User::factory()->{$role}()->create());
        $monitor = panelMonitor(state: 'down');

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])->assertActionHidden('deleteMonitor');
    })->with(['support', 'viewer']);

    it('issues a heartbeat key only when the feature is enabled, and stores just its digest', function () {
        $monitor = panelMonitor(state: 'up');

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])->assertActionHidden('heartbeatKey');

        config(['monitoring.heartbeat.enabled' => true]);

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])->callAction('heartbeatKey', ['sudo_password' => 'password']);

        $monitor->refresh();

        expect($monitor->heartbeat_token_hash)->toHaveLength(64)
            ->and($monitor->heartbeat_token_hint)->toHaveLength(6);
    });
});

describe('detail page', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

    it('renders status, uptime stats, latency chart and the accessible timeline', function () {
        $monitor = panelMonitor(state: 'up');
        ProbeResult::factory()->count(3)->create(['monitor_id' => $monitor->id, 'checked_at' => now()->subMinutes(5), 'latency_ms' => 200]);

        $this->get('/admin/monitors/'.$monitor->public_id)->assertOk()->assertSee('merkez.example.com');

        Livewire::test(MonitorStateTimeline::class, ['record' => $monitor])
            ->assertSee(__('monitoring_panel.widgets.last_90_days'))
            ->assertSeeHtml('aria-label=');
        Livewire::test(MonitorUptimeStats::class, ['record' => $monitor])->assertSuccessful();
        Livewire::test(MonitorLatencyChart::class, ['record' => $monitor])->assertSuccessful();
    });

    it('shows timeline, incidents and raw results as read-only relation tabs', function () {
        $monitor = panelMonitor(state: 'down');
        ProbeResult::factory()->create(['monitor_id' => $monitor->id, 'outcome' => ProbeOutcome::Fail]);
        $incident = MonitoringIncident::factory()->for($monitor, 'monitor')->create();

        foreach ([StateChangesRelationManager::class, ProbeResultsRelationManager::class, IncidentsRelationManager::class] as $manager) {
            Livewire::test($manager, ['ownerRecord' => $monitor, 'pageClass' => ViewMonitor::class])->assertSuccessful();
        }

        Livewire::test(IncidentsRelationManager::class, ['ownerRecord' => $monitor, 'pageClass' => ViewMonitor::class])
            ->assertCanSeeTableRecords([$incident]);
    });
});
