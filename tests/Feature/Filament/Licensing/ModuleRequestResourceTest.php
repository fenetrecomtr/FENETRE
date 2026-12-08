<?php

use App\Enums\Licensing\ModuleGrantEffect;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Filament\Resources\Licensing\LicenseModuleRequests\LicenseModuleRequestResource;
use App\Filament\Resources\Licensing\LicenseModuleRequests\Pages\ListLicenseModuleRequests;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Models\Module;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

function openRequest(array $state = []): LicenseModuleRequest
{
    $module = Module::create(['key' => 'mod'.fake()->unique()->numerify('###'), 'name' => ['en' => 'Modül']]);

    return LicenseModuleRequest::factory()->create(array_merge([
        'license_id' => License::factory()->create()->getKey(),
        'module_id' => $module->getKey(),
        'status' => ModuleRequestStatus::Open,
    ], $state));
}

it('has no create or delete pages', function () {
    expect(array_keys(LicenseModuleRequestResource::getPages()))->toBe(['index']);
});

it('opens per role and lets support handle requests', function (string $role, bool $canView, bool $canUpdate) {
    test()->actingAs(User::factory()->{$role}()->create());
    $request = openRequest();

    expect(LicenseModuleRequestResource::canViewAny())->toBe($canView)
        ->and(auth()->user()->can('update', $request))->toBe($canUpdate);
})->with([
    'owner' => ['owner', true, true],
    'admin' => ['admin', true, true],
    'editor' => ['editor', false, false],
    'support' => ['support', true, true],
    'viewer' => ['viewer', true, false],
]);

it('shows only open and in-progress requests by default', function () {
    test()->actingAs(User::factory()->admin()->create());
    $open = openRequest();
    $done = openRequest(['status' => ModuleRequestStatus::Granted]);

    Livewire::test(ListLicenseModuleRequests::class)
        ->assertCanSeeTableRecords([$open])
        ->assertCanNotSeeTableRecords([$done])
        ->removeTableFilter('status')
        ->assertCanSeeTableRecords([$open, $done]);
});

it('grants the module in one step: upserts the license module, closes the request and records the handler', function () {
    $admin = User::factory()->admin()->create();
    test()->actingAs($admin);
    $request = openRequest();

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('grant')->table($request), ['handling_note' => 'havale geldi', 'sudo_password' => 'password'])
        ->assertNotified(__('license_panel.actions.grant.done'));

    $request->refresh();
    $grant = LicenseModule::query()->where('license_id', $request->license_id)->where('module_id', $request->module_id)->sole();

    expect($request->status)->toBe(ModuleRequestStatus::Granted)
        ->and($request->handled_by)->toBe($admin->getKey())
        ->and($request->handled_at)->not->toBeNull()
        ->and($grant->effect)->toBe(ModuleGrantEffect::Grant)
        ->and($request->license->entitlementKeys())->toContain($request->module->key);
});

it('turns an existing deny exception into a grant', function () {
    test()->actingAs(User::factory()->admin()->create());
    $request = openRequest();
    LicenseModule::factory()->create(['license_id' => $request->license_id, 'module_id' => $request->module_id, 'effect' => ModuleGrantEffect::Deny]);

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('grant')->table($request), ['override_deny' => true, 'handling_note' => 'itiraz çözüldü', 'sudo_password' => 'password']);

    expect(LicenseModule::query()->where('license_id', $request->license_id)->count())->toBe(1)
        ->and(LicenseModule::query()->sole()->effect)->toBe(ModuleGrantEffect::Grant);
});

it('declines with a mandatory note and does not touch license modules', function () {
    test()->actingAs(User::factory()->support()->create());
    $request = openRequest();

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('decline')->table($request), ['handling_note' => ''])
        ->assertHasActionErrors(['handling_note' => 'required']);

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('decline')->table($request), ['handling_note' => 'uygun değil']);

    expect($request->refresh()->status)->toBe(ModuleRequestStatus::Declined)
        ->and(LicenseModule::query()->count())->toBe(0);
});

it('moves open requests to in progress and offers no further action on closed ones', function () {
    test()->actingAs(User::factory()->admin()->create());
    $request = openRequest();
    $closed = openRequest(['status' => ModuleRequestStatus::Declined]);

    Livewire::test(ListLicenseModuleRequests::class)
        ->callAction(TestAction::make('startProgress')->table($request))
        ->removeTableFilter('status')
        ->assertActionHidden(TestAction::make('grant')->table($closed))
        ->assertActionHidden(TestAction::make('decline')->table($closed));

    expect($request->refresh()->status)->toBe(ModuleRequestStatus::InProgress);
});

it('hides handling actions from viewers', function () {
    test()->actingAs(User::factory()->viewer()->create());
    $request = openRequest();

    Livewire::test(ListLicenseModuleRequests::class)
        ->assertActionHidden(TestAction::make('grant')->table($request));
});
