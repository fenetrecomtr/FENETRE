<?php

use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\ModuleGrantEffect;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Filament\Resources\Licensing\LicenseModuleRequests\Pages\ListLicenseModuleRequests;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Models\Module;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** Açık bir talep; `license` durumu verilebilir. */
function pendingRequest(array $licenseState = []): LicenseModuleRequest
{
    $module = Module::create(['key' => 'mod'.fake()->unique()->numerify('###'), 'name' => ['en' => 'Modül']]);

    return LicenseModuleRequest::factory()->create([
        'license_id' => License::factory()->create($licenseState)->getKey(),
        'module_id' => $module->getKey(),
        'status' => ModuleRequestStatus::Open,
    ]);
}

it('does not let the support role grant a paid module without the license update permission', function () {
    test()->actingAs(User::factory()->support()->create());
    $request = pendingRequest();

    expect(auth()->user()->can('update', $request))->toBeTrue()
        ->and(auth()->user()->can('update', $request->license))->toBeFalse();

    Livewire::test(ListLicenseModuleRequests::class)
        ->assertActionHidden(TestAction::make('grant')->table($request));

    expect(LicenseModule::query()->count())->toBe(0);
});

it('requires a handling note and the password to grant', function () {
    test()->actingAs(User::factory()->admin()->create());
    $request = pendingRequest();

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('grant')->table($request), ['handling_note' => '', 'sudo_password' => 'password'])
        ->assertHasActionErrors(['handling_note' => 'required']);

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('grant')->table($request), ['handling_note' => 'havale', 'sudo_password' => 'wrong']);

    expect(LicenseModule::query()->count())->toBe(0);
});

it('refuses to overwrite an administrator deny rule unless the override is confirmed', function () {
    test()->actingAs(User::factory()->admin()->create());
    $request = pendingRequest();
    LicenseModule::factory()->create(['license_id' => $request->license_id, 'module_id' => $request->module_id, 'effect' => ModuleGrantEffect::Deny]);

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('grant')->table($request), ['handling_note' => 'havale', 'sudo_password' => 'password'])
        ->assertHasActionErrors();

    expect(LicenseModule::query()->sole()->effect)->toBe(ModuleGrantEffect::Deny)
        ->and($request->refresh()->status)->toBe(ModuleRequestStatus::Open);
});

it('does not grant on a revoked license', function () {
    test()->actingAs(User::factory()->admin()->create());
    $request = pendingRequest(['status' => LicenseStatus::Revoked]);

    Livewire::test(ListLicenseModuleRequests::class)
        ->assertActionHidden(TestAction::make('grant')->table($request));

    expect(LicenseModule::query()->count())->toBe(0);
});

it('records the reason in the activity log when a module is granted', function () {
    test()->actingAs(User::factory()->admin()->create());
    $request = pendingRequest();

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('grant')->table($request), ['handling_note' => 'fatura 4711', 'sudo_password' => 'password']);

    $activity = Activity::query()->where('description', 'like', '%module_granted%')->latest('id')->first();

    expect($activity)->not->toBeNull()
        ->and($activity->properties['reason'])->toBe('fatura 4711');
});
