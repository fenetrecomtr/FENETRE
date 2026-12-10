<?php

use App\Enums\Monitoring\HealthState;
use App\Filament\Resources\Monitoring\Components\ComponentResource;
use App\Filament\Resources\Monitoring\Components\Pages\CreateComponent;
use App\Filament\Resources\Monitoring\Components\Pages\EditComponent;
use App\Filament\Resources\Monitoring\Components\Pages\ListComponents;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\User;
use App\Services\Monitoring\Status\Checks\WebsiteCheck;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Feature\Monitoring\Status\StatusFixtures;

require_once __DIR__.'/StatusFixtures.php';

it('lists the components for an owner', function (): void {
    $component = StatusFixtures::component('license_api');
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ListComponents::class)->assertSuccessful()->assertCanSeeTableRecords([$component]);
});

it('creates a component with translations and an allowed internal check', function (): void {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CreateComponent::class)
        ->fillForm([
            'name' => ['tr' => 'Yeni Hizmet', 'en' => 'New Service'],
            'key' => 'new_service',
            'group_key' => 'platform',
            'sort' => 5,
            'check_class' => WebsiteCheck::class,
            'is_public' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $component = Component::query()->where('key', 'new_service')->sole();

    expect($component->getTranslation('name', 'en'))->toBe('New Service')
        ->and($component->check_class)->toBe(WebsiteCheck::class)
        ->and($component->created_by)->not->toBeNull();
});

it('rejects an arbitrary check class, an invalid key and a duplicate key', function (): void {
    StatusFixtures::component('taken_key');
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CreateComponent::class)
        ->fillForm(['name' => ['tr' => 'X'], 'key' => 'taken_key', 'group_key' => 'platform', 'sort' => 1, 'check_class' => 'Illuminate\\Support\\Str'])
        ->call('create')
        ->assertHasFormErrors(['key', 'check_class']);

    Livewire::test(CreateComponent::class)
        ->fillForm(['name' => ['tr' => 'X'], 'key' => 'Bad Key!', 'group_key' => 'platform', 'sort' => 1])
        ->call('create')
        ->assertHasFormErrors(['key']);
});

it('edits a component and sets a manual status', function (): void {
    $component = StatusFixtures::component('license_api');
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(EditComponent::class, ['record' => $component->getRouteKey()])
        ->fillForm(['status_override' => HealthState::Maintenance->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($component->fresh()->status_override)->toBe(HealthState::Maintenance);
});

it('keeps the status page resource away from roles without the settings permissions', function (string $role): void {
    $this->actingAs(User::factory()->{$role}()->create());

    expect(ComponentResource::canViewAny())->toBeFalse()
        ->and(Gate::allows('create', Component::class))->toBeFalse();
})->with(['editor', 'support', 'viewer']);

it('shows the resource under the monitoring navigation group', function (): void {
    $this->actingAs(User::factory()->owner()->create());

    expect(ComponentResource::getNavigationGroup())->toBe(__('navigation.monitoring'));
});

it('does not let anyone delete a component that has uptime history or incidents', function (): void {
    $owner = User::factory()->owner()->create();
    $fresh = StatusFixtures::component('fresh_service');
    $withHistory = StatusFixtures::component('old_service');
    $withHistory->daily()->create(['day' => now()->toDateString(), 'up_seconds' => 3600]);
    $withIncident = StatusFixtures::component('incident_service');
    MonitoringIncident::factory()->create(['component_id' => $withIncident->id, 'monitor_id' => null]);

    expect(Gate::forUser($owner)->allows('delete', $fresh))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('delete', $withHistory))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('delete', $withIncident))->toBeFalse();
});
