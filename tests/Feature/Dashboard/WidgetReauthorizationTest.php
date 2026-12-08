<?php

use App\Filament\Widgets\Dashboard\CustomerSummary;
use App\Models\User;
use App\Support\Dashboard\DashboardDomain;
use Livewire\Livewire;

it('serves a refresh to a user who still holds the permission', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CustomerSummary::class)->call('$refresh')->assertOk();
});

it('refuses a refresh once the permission is gone while the tab stays open', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);

    $component = Livewire::test(CustomerSummary::class)->assertOk();

    // Açık sekme varken hesap pasifleşir (izin matrisi değişimiyle aynı sonuç: izin yok).
    $user->is_active = false;

    $component->call('$refresh')->assertForbidden();
});

it('refuses a domain signal for a user who lost the permission', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);

    $component = Livewire::test(CustomerSummary::class);
    $user->is_active = false;

    $component->dispatch('dashboard-domain-changed', domain: DashboardDomain::Customers->value, epoch: 5)->assertForbidden();
});

it('ignores a signal whose epoch it has already processed', function () {
    $this->actingAs(User::factory()->owner()->create());

    $component = Livewire::test(CustomerSummary::class)
        ->dispatch('dashboard-domain-changed', domain: 'customers', epoch: 7)
        ->assertSet('seenEpochs', ['customers' => 7]);

    // Eski ya da yinelenen çağ yok sayılır; yeni çağ kaydedilir.
    $component->dispatch('dashboard-domain-changed', domain: 'customers', epoch: 6)->assertSet('seenEpochs', ['customers' => 7]);
    $component->dispatch('dashboard-domain-changed', domain: 'customers', epoch: 8)->assertSet('seenEpochs', ['customers' => 8]);
});

it('does not record an epoch for the polling wildcard or for another domain', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CustomerSummary::class)
        ->dispatch('dashboard-domain-changed', domain: '*', epoch: 0)
        ->dispatch('dashboard-domain-changed', domain: 'support', epoch: 4)
        ->assertSet('seenEpochs', []);
});
