<?php

use App\Enums\Licensing\SigningKeyStatus;
use App\Filament\Resources\Licensing\LicenseSigningKeys\LicenseSigningKeyResource;
use App\Filament\Resources\Licensing\LicenseSigningKeys\Pages\ListLicenseSigningKeys;
use App\Models\License;
use App\Models\LicenseSigningKey;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('is available to the owner only', function (string $role, bool $canView) {
    test()->actingAs(User::factory()->{$role}()->create());

    expect(LicenseSigningKeyResource::canViewAny())->toBe($canView);
})->with([
    'owner' => ['owner', true],
    'admin' => ['admin', false],
    'editor' => ['editor', false],
    'support' => ['support', false],
    'viewer' => ['viewer', false],
]);

it('exposes no create, edit or delete page and never shows private key material', function () {
    expect(array_keys(LicenseSigningKeyResource::getPages()))->toBe(['index']);

    test()->actingAs(User::factory()->owner()->create());
    $key = LicenseSigningKey::factory()->active()->create();

    Livewire::test(ListLicenseSigningKeys::class)
        ->assertCanSeeTableRecords([$key])
        ->assertDontSee('PRIVATE KEY');
});

it('retires a pending key only after the password check and refuses when licenses are pinned', function () {
    test()->actingAs(User::factory()->owner()->create());
    LicenseSigningKey::factory()->active()->create();
    $next = LicenseSigningKey::factory()->create();
    License::factory()->create(['signing_key_id' => $next->getKey()]);

    // Yanlış parola: eylem çalışmaz, anahtar bekleyen durumda kalır.
    Livewire::test(ListLicenseSigningKeys::class)
        ->callAction(TestAction::make('retire')->table($next), ['sudo_password' => 'yanlis'])
        ->assertNotified(__('security.sudo.failed'));

    expect($next->refresh()->status)->toBe(SigningKeyStatus::Next);

    Livewire::test(ListLicenseSigningKeys::class)
        ->callAction(TestAction::make('retire')->table($next), ['sudo_password' => 'password'])
        ->assertNotified(__('license.keys.errors.licenses_pinned'));

    expect($next->refresh()->status)->toBe(SigningKeyStatus::Next);

    License::query()->update(['signing_key_id' => null]);

    // Parola penceresi ilk denemede açıldı; ikinci denemede parola alanı sorulmaz.
    Livewire::test(ListLicenseSigningKeys::class)
        ->callAction(TestAction::make('retire')->table($next))
        ->assertNotified(__('license_panel.actions.retire_key.done'));

    expect($next->refresh()->status)->toBe(SigningKeyStatus::Retired);
});

it('offers activate and retire only for the pending key', function () {
    test()->actingAs(User::factory()->owner()->create());
    $active = LicenseSigningKey::factory()->active()->create();
    $next = LicenseSigningKey::factory()->create();

    Livewire::test(ListLicenseSigningKeys::class)
        ->assertActionHidden(TestAction::make('activate')->table($active))
        ->assertActionVisible(TestAction::make('activate')->table($next))
        ->assertActionHidden(TestAction::make('retire')->table($active));
});

it('runs the health check and reports a missing key directory', function () {
    test()->actingAs(User::factory()->owner()->create());
    config(['licensing.signing.keys_directory' => null]);

    Livewire::test(ListLicenseSigningKeys::class)
        ->callAction('healthCheck')
        ->assertNotified(__('license_panel.actions.health_check.issues'));
});
