<?php

use App\Enums\Licensing\ActivationStatus;
use App\Filament\Resources\Licensing\LicenseActivations\LicenseActivationResource;
use App\Filament\Resources\Licensing\LicenseActivations\Pages\ListLicenseActivations;
use App\Models\LicenseActivation;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('is read only: no create, edit or delete pages exist', function () {
    $pages = array_keys(LicenseActivationResource::getPages());

    expect($pages)->toBe(['index']);
});

it('opens per role according to the permission map', function (string $role, bool $canView) {
    test()->actingAs(User::factory()->{$role}()->create());

    expect(LicenseActivationResource::canViewAny())->toBe($canView);
})->with([
    'owner' => ['owner', true],
    'admin' => ['admin', true],
    'editor' => ['editor', false],
    'support' => ['support', true],
    'viewer' => ['viewer', true],
]);

it('lists activations and filters the stale ones', function () {
    test()->actingAs(User::factory()->admin()->create());
    $fresh = LicenseActivation::factory()->create(['last_seen_at' => now()]);
    $stale = LicenseActivation::factory()->create(['last_seen_at' => now()->subDays(5)]);

    Livewire::test(ListLicenseActivations::class)
        ->assertCanSeeTableRecords([$fresh, $stale])
        ->filterTable('stale', true)
        ->assertCanSeeTableRecords([$stale])
        ->assertCanNotSeeTableRecords([$fresh]);
});

it('resets a binding with a reason after the password check and keeps the record', function () {
    $admin = User::factory()->admin()->create();
    test()->actingAs($admin);
    $activation = LicenseActivation::factory()->create(['status' => ActivationStatus::Active]);

    Livewire::test(ListLicenseActivations::class)
        ->callAction(TestAction::make('release')->table($activation), ['release_reason' => '', 'sudo_password' => 'password'])
        ->assertHasActionErrors(['release_reason' => 'required']);

    Livewire::test(ListLicenseActivations::class)
        ->callAction(TestAction::make('release')->table($activation), ['release_reason' => 'taşındı', 'sudo_password' => 'yanlis'])
        ->assertNotified(__('security.sudo.failed'));

    expect($activation->refresh()->status)->toBe(ActivationStatus::Active);

    Livewire::test(ListLicenseActivations::class)
        ->callAction(TestAction::make('release')->table($activation), ['release_reason' => 'taşındı', 'sudo_password' => 'password'])
        ->assertNotified(__('license_panel.actions.release.done'));

    $activation->refresh();
    expect($activation->status)->toBe(ActivationStatus::Released)
        ->and($activation->released_by)->toBe($admin->getKey())
        ->and($activation->release_reason)->toBe('taşındı')
        ->and(LicenseActivation::query()->count())->toBe(1);
});

it('hides the reset action from roles without the reset permission', function () {
    test()->actingAs(User::factory()->support()->create());
    $activation = LicenseActivation::factory()->create();

    Livewire::test(ListLicenseActivations::class)
        ->assertActionHidden(TestAction::make('release')->table($activation));
});
