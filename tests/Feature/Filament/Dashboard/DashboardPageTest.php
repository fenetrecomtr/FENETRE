<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\DashboardSettings;
use App\Livewire\Dashboard\FilterState;
use App\Models\Dashboard\DashboardPreference;
use App\Models\User;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use Livewire\Livewire;

it('validates the custom range and reports the reason', function (array $state, ?string $error) {
    expect(FilterState::error($state))->toBe($error);
})->with([
    'valid' => [['preset' => 'custom', 'from' => '2026-01-01', 'to' => '2026-02-01'], null],
    'reversed' => [['preset' => 'custom', 'from' => '2026-02-01', 'to' => '2026-01-01'], 'range_reversed'],
    'too long' => [['preset' => 'custom', 'from' => '2020-01-01', 'to' => '2026-01-01'], 'range_too_long'],
    'missing' => [['preset' => 'custom', 'from' => '', 'to' => ''], 'range_missing'],
    'preset needs no dates' => [['preset' => 'last_7_days'], null],
]);

it('falls back to the default filter for an unknown preset', function () {
    $fallback = DashboardFilter::forPreset(DashboardRangePreset::Last30Days, null);

    expect(FilterState::resolve(['preset' => 'bogus'], $fallback))->toBe($fallback);
});

it('opens the dashboard with the saved default period and remembers a new choice', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->assertSet('filters.preset', DashboardRangePreset::Last30Days->value)
        ->set('filters.preset', DashboardRangePreset::Last7Days->value);

    expect(DashboardPreference::where('user_id', $user->id)->value('default_range'))->toBe(DashboardRangePreset::Last7Days);

    Livewire::test(Dashboard::class)->assertSet('filters.preset', DashboardRangePreset::Last7Days->value);
});

it('lets only active users with the customize permission open the layout page', function () {
    $this->actingAs(User::factory()->owner()->inactive()->create());
    expect(DashboardSettings::canAccess())->toBeFalse();

    $this->actingAs(User::factory()->owner()->create());
    expect(DashboardSettings::canAccess())->toBeTrue();

    Livewire::test(DashboardSettings::class)->assertOk();
});
