<?php

use App\Enums\Monitoring\IncidentStatus;
use App\Filament\Resources\Monitoring\Components\Pages\ListComponents;
use App\Filament\Resources\Monitoring\Incidents\Pages\ViewIncident;
use App\Filament\Resources\Monitoring\Monitors\Pages\CreateMonitor;
use App\Filament\Resources\Monitoring\Monitors\Pages\ListMonitors;
use App\Filament\Resources\Monitoring\Monitors\Pages\ViewMonitor;
use App\Jobs\Monitoring\RunSingleProbe;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function (): void {
    Cache::flush();
});

function hardeningMonitor(): InstallationMonitor
{
    $customer = Customer::create(['type' => 'organization', 'name' => 'Sınır A.Ş.', 'locale' => 'tr']);
    $installation = $customer->installations()->create(['label' => 'Merkez', 'domain' => 'merkez.example.com']);

    return InstallationMonitor::factory()->up()->create(['installation_id' => $installation->id]);
}

describe('bulk check goes through the queue (B-09, B-12)', function (): void {
    it('queues one job per selected monitor instead of probing inside the web request', function (): void {
        Bus::fake();
        $this->actingAs(User::factory()->owner()->create());
        $monitors = collect(range(1, 3))->map(fn (): InstallationMonitor => hardeningMonitor());

        Livewire::test(ListMonitors::class)
            ->selectTableRecords($monitors->pluck('id')->all())
            ->callAction(TestAction::make('bulkCheck')->table()->bulk());

        Bus::assertDispatchedTimes(RunSingleProbe::class, 3);
    });

    it('stops a user who exhausted the per minute probe quota', function (): void {
        Bus::fake();
        config(['monitoring.manual_probe_per_minute' => 2]);
        $this->actingAs(User::factory()->owner()->create());
        $monitors = collect(range(1, 3))->map(fn (): InstallationMonitor => hardeningMonitor());

        Livewire::test(ListMonitors::class)
            ->selectTableRecords($monitors->pluck('id')->all())
            ->callAction(TestAction::make('bulkCheck')->table()->bulk());

        Bus::assertNotDispatched(RunSingleProbe::class);
    });
});

describe('sub actions respect their own permissions (B-12)', function (): void {
    it('lets the support role open an incident from the monitor page via the incidents permission', function (): void {
        $this->actingAs(User::factory()->support()->create());
        $monitor = hardeningMonitor();

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])
            ->callAction('openIncident', ['note' => 'Müşteri aradı.']);

        expect(MonitoringIncident::query()->where('monitor_id', $monitor->id)->exists())->toBeTrue();
    });

    it('hides the open incident action from roles without the incidents permission', function (): void {
        $this->actingAs(User::factory()->viewer()->create());
        $monitor = hardeningMonitor();

        Livewire::test(ViewMonitor::class, ['record' => $monitor->public_id])->assertActionHidden('openIncident');
    });

    it('does not create an installation through the wizard without the installation permission', function (): void {
        $this->actingAs(User::factory()->admin()->create());
        $customer = Customer::create(['type' => 'organization', 'name' => 'Yeni A.Ş.', 'locale' => 'tr']);

        // Kurulum izni olmayan bir yönetici (özel politika): izleme izni tek başına kurulum açmaya yetmez.
        $denyingPolicy = new class
        {
            public function create(): bool
            {
                return false;
            }
        };
        Gate::policy(Installation::class, $denyingPolicy::class);

        // Gerçek sihirbaz akışı: form doldurulup kaydedildiğinde yetki reddi 403 olarak döner.
        Livewire::test(CreateMonitor::class)
            ->fillForm([
                'customer_id' => $customer->id,
                'installation_mode' => 'new',
                'new_label' => 'X',
                'new_domain' => 'x.example.com',
                'check_after_create' => false,
            ])
            ->call('create')
            ->assertForbidden();

        expect(Installation::query()->where('customer_id', $customer->id)->exists())->toBeFalse();
    });
});

describe('incident publishing from the panel (B-11)', function (): void {
    it('lets an owner publish and unpublish an incident and add a public update in every language', function (): void {
        $this->actingAs(User::factory()->owner()->create());
        $incident = MonitoringIncident::factory()->for(hardeningMonitor(), 'monitor')->create();
        $locales = array_keys(config('locales.supported'));

        $data = ['kind' => 'investigating'];
        foreach ($locales as $locale) {
            $data['body_'.$locale] = 'Güncelleme '.$locale;
        }

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])->callAction('addPublicUpdate', $data);

        expect($incident->fresh()->is_public)->toBeTrue()
            ->and($incident->updates()->where('is_public', true)->count())->toBe(1);

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])->callAction('unpublish');
        expect($incident->fresh()->is_public)->toBeFalse();

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])->callAction('publish');
        expect($incident->fresh()->is_public)->toBeTrue();
    });

    it('does not offer publishing to a role without the publish permission', function (): void {
        $this->actingAs(User::factory()->support()->create());
        $incident = MonitoringIncident::factory()->for(hardeningMonitor(), 'monitor')->create();

        Livewire::test(ViewIncident::class, ['record' => $incident->public_id])
            ->assertActionHidden('publish')
            ->assertActionHidden('addPublicUpdate');
    });

    it('opens a component incident from the component list', function (): void {
        $this->actingAs(User::factory()->owner()->create());
        $component = Component::query()->create(['key' => 'support-desk', 'group_key' => 'platform', 'name' => ['en' => 'Support']]);

        Livewire::test(ListComponents::class)
            ->callAction(TestAction::make('openIncident')->table($component), ['peak' => 'down', 'public' => true]);

        $incident = MonitoringIncident::query()->where('component_id', $component->id)->firstOrFail();

        expect($incident->status)->toBe(IncidentStatus::Open)
            ->and($incident->monitor_id)->toBeNull()
            ->and($incident->is_public)->toBeTrue();
    });
});
