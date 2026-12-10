<?php

use App\Enums\Monitoring\HealthState;
use App\Filament\Pages\Monitoring\LiveBoardPage;
use App\Livewire\Monitoring\LiveBoard;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\StateChange;
use App\Models\User;
use Livewire\Livewire;

it('shows state counts, attention list and recent transitions', function (): void {
    $down = InstallationMonitor::factory()->down()->create();
    InstallationMonitor::factory()->up()->count(2)->create();
    StateChange::factory()->create(['monitor_id' => $down->id, 'from_state' => HealthState::Up, 'to_state' => HealthState::Down]);

    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(LiveBoard::class)
        ->assertSee($down->installation->label)
        ->assertSeeHtml('data-live-count="down"')
        ->assertSeeHtml('data-live-attention')
        ->assertSeeHtml('data-live-feed-item');
});

it('refreshes with the newest data when the client asks for it', function (): void {
    $this->actingAs(User::factory()->owner()->create());

    $component = Livewire::test(LiveBoard::class)->assertDontSeeHtml('data-live-attention');

    $monitor = InstallationMonitor::factory()->down()->create();

    $component->dispatch('monitoring-live-refresh')->assertSee($monitor->installation->label);
});

it('forbids users without monitoring.view', function (): void {
    $this->actingAs(User::factory()->editor()->create());

    Livewire::test(LiveBoard::class)->assertForbidden();
});

it('forbids guests on the page', function (): void {
    $this->get('/admin/monitoring-live')->assertRedirect('/admin/login');
});

it('restricts the page to monitoring.view', function (): void {
    $this->actingAs(User::factory()->editor()->create());
    expect(LiveBoardPage::canAccess())->toBeFalse();

    $this->actingAs(User::factory()->support()->create());
    expect(LiveBoardPage::canAccess())->toBeTrue();
});

it('renders the page for an authorized admin', function (): void {
    $this->actingAs(User::factory()->owner()->create());

    $this->get('/admin/monitoring-live')->assertOk()->assertSeeLivewire(LiveBoard::class);
});
