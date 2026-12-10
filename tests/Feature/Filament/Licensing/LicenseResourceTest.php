<?php

use App\Enums\Licensing\LicenseStatus;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Filament\Resources\Licensing\Licenses\Pages\CreateLicense;
use App\Filament\Resources\Licensing\Licenses\Pages\EditLicense;
use App\Filament\Resources\Licensing\Licenses\Pages\ListLicenses;
use App\Filament\Resources\Licensing\Licenses\Pages\ViewLicense;
use App\Filament\Resources\Licensing\Licenses\RelationManagers\ModulesRelationManager;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseModule;
use App\Models\Module;
use App\Models\Plan;
use App\Models\SavedFilter;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** Oturumu verilen rolle açar. */
function actAs(string $role): User
{
    $user = User::factory()->{$role}()->create();
    test()->actingAs($user);

    return $user;
}

function newLicense(array $state = []): License
{
    return License::factory()->create($state);
}

describe('permissions per role', function () {
    it('lets each role into the license list according to the permission map', function (string $role, bool $canView, bool $canCreate) {
        actAs($role);

        expect(LicenseResource::canViewAny())->toBe($canView)
            ->and(LicenseResource::canCreate())->toBe($canCreate);
    })->with([
        'owner' => ['owner', true, true],
        'admin' => ['admin', true, true],
        'editor' => ['editor', false, false],
        'support' => ['support', true, false],
        'viewer' => ['viewer', true, false],
    ]);

    it('hides critical actions from roles that only view', function (string $role) {
        actAs($role);
        $license = newLicense();

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->assertActionHidden('revealKey')
            ->assertActionHidden('suspend')
            ->assertActionHidden('rotateKey')
            ->assertActionHidden('revoke');
    })->with(['support', 'viewer']);
});

describe('create', function () {
    it('issues a license with a generated key and never puts the key in a notification', function () {
        actAs('admin');
        $customer = Customer::create(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'locale' => 'tr']);
        $plan = Plan::create(['code' => 'pro', 'name' => ['en' => 'Pro']]);

        $component = Livewire::test(CreateLicense::class)
            ->fillForm(['customer_id' => $customer->getKey(), 'plan_id' => $plan->getKey(), 'max_activations' => 2, 'update_channel' => 'beta', 'notes' => 'ilk lisans'])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified(__('license_panel.created.title'));

        $license = License::query()->sole();
        expect($license->customer_id)->toBe($customer->getKey())
            ->and($license->plan_id)->toBe($plan->getKey())
            ->and($license->max_activations)->toBe(2)
            ->and($license->getAttribute('update_channel'))->toBe('beta')
            ->and($license->status)->toBe(LicenseStatus::Active)
            ->and($license->key_hint)->toHaveLength(5)
            ->and($license->created_by)->not->toBeNull()
            ->and(json_encode(session('filament.notifications')))->not->toContain($license->key);

        $component->assertRedirect(LicenseResource::getUrl('view', ['record' => $license]));
    });

    it('validates the required fields and the grace days range', function () {
        actAs('admin');

        Livewire::test(CreateLicense::class)
            ->fillForm(['customer_id' => null, 'plan_id' => null, 'grace_days' => 99, 'max_activations' => 0])
            ->call('create')
            ->assertHasFormErrors(['customer_id' => 'required', 'plan_id' => 'required', 'grace_days', 'max_activations']);
    });

    it('rejects an expiry date in the past on create', function () {
        actAs('admin');
        $license = newLicense();

        Livewire::test(CreateLicense::class)
            ->fillForm(['customer_id' => $license->customer_id, 'plan_id' => $license->plan_id, 'expires_at' => now()->subDay()->toDateTimeString(), 'max_activations' => 1])
            ->call('create')
            ->assertHasFormErrors(['expires_at']);
    });

    it('preselects the customer when coming from the customer tab', function () {
        actAs('admin');
        $license = newLicense();

        Livewire::withQueryParams(['customer' => $license->customer->public_id])
            ->test(CreateLicense::class)
            ->assertFormSet(['customer_id' => $license->customer->getKey()]);

        Livewire::withQueryParams(['customer' => 'unknown-public-id'])
            ->test(CreateLicense::class)
            ->assertFormSet(['customer_id' => null]);
    });

    it('forbids creating a license for roles without the create permission', function (string $role) {
        actAs($role);

        $this->get(LicenseResource::getUrl('create'))->assertForbidden();
    })->with(['support', 'viewer']);
});

describe('edit', function () {
    it('keeps the key and customer untouched on update', function () {
        actAs('admin');
        $license = newLicense();
        $originalKey = $license->key;
        $otherCustomer = Customer::create(['type' => 'organization', 'name' => 'Başka', 'locale' => 'tr']);

        Livewire::test(EditLicense::class, ['record' => $license->getRouteKey()])
            ->fillForm(['customer_id' => $otherCustomer->getKey(), 'max_activations' => 5, 'notes' => 'güncel'])
            ->call('save')
            ->assertHasNoFormErrors();

        $license->refresh();
        expect($license->max_activations)->toBe(5)
            ->and($license->notes)->toBe('güncel')
            ->and($license->key)->toBe($originalKey)
            ->and($license->customer_id)->not->toBe($otherCustomer->getKey());
    });

    it('does not allow editing a revoked license', function () {
        actAs('admin');
        $license = newLicense(['status' => LicenseStatus::Revoked]);

        $this->get(LicenseResource::getUrl('edit', ['record' => $license]))->assertForbidden();
    });
});

describe('actions', function () {
    it('reveals the key only after the password check and logs every reveal', function () {
        $admin = actAs('admin');
        $license = newLicense();

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->callAction('revealKey', ['sudo_password' => 'wrong'])
            ->assertNotified(__('security.sudo.failed'));

        expect(Activity::query()->where('event', 'key_revealed')->count())->toBe(0);

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->callAction('revealKey', ['sudo_password' => 'password']);

        $log = Activity::query()->where('event', 'key_revealed')->sole();
        expect($log->subject_id)->toBe($license->getKey())
            ->and($log->causer_id)->toBe($admin->getKey())
            ->and(json_encode($log->properties))->not->toContain($license->key);
    });

    it('suspends and reactivates with a reason and writes the audit trail', function () {
        actAs('admin');
        $license = newLicense();

        Livewire::test(ListLicenses::class)
            ->callAction(TestAction::make('suspend')->table($license), ['status_reason' => 'ödeme gecikti'])
            ->assertNotified(__('license_panel.actions.suspend.done'));

        $license->refresh();
        expect($license->status)->toBe(LicenseStatus::Suspended)
            ->and($license->status_reason)->toBe('ödeme gecikti')
            ->and($license->status_changed_at)->not->toBeNull();

        Livewire::test(ListLicenses::class)
            ->callAction(TestAction::make('reactivate')->table($license))
            ->assertNotified(__('license_panel.actions.reactivate.done'));

        expect($license->refresh()->status)->toBe(LicenseStatus::Active)
            ->and(Activity::query()->where('subject_type', License::class)->where('subject_id', $license->getKey())->count())->toBeGreaterThan(0);
    });

    it('requires a reason to suspend', function () {
        actAs('admin');
        $license = newLicense();

        Livewire::test(ListLicenses::class)
            ->callAction(TestAction::make('suspend')->table($license), ['status_reason' => ''])
            ->assertHasActionErrors(['status_reason' => 'required']);
    });

    it('revokes permanently only when the key hint is typed and the password is confirmed', function () {
        actAs('admin');
        $license = newLicense();

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->callAction('revoke', ['confirm' => 'yanlis', 'status_reason' => 'sözleşme feshi', 'sudo_password' => 'password'])
            ->assertHasActionErrors(['confirm']);

        expect($license->refresh()->status)->toBe(LicenseStatus::Active);

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->callAction('revoke', ['confirm' => $license->key_hint, 'status_reason' => 'sözleşme feshi', 'sudo_password' => 'password'])
            ->assertNotified(__('license_panel.actions.revoke.done'));

        expect($license->refresh()->status)->toBe(LicenseStatus::Revoked);

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->assertActionHidden('revoke')
            ->assertActionHidden('suspend')
            ->assertActionHidden('rotateKey');
    });

    it('rotates the key after the password check and keeps domain bindings', function () {
        actAs('admin');
        $license = newLicense();
        $activation = LicenseActivation::factory()->create(['license_id' => $license->getKey()]);
        $oldHash = $license->key_hash;

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->callAction('rotateKey', ['sudo_password' => 'password'])
            ->assertNotified(__('license_panel.actions.rotate_key.done'));

        $license->refresh();
        expect($license->key_hash)->not->toBe($oldHash)
            ->and($activation->fresh()->status->value)->toBe('active');
    });

    it('extends the term with a future date only', function () {
        actAs('admin');
        $license = newLicense();

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->callAction('extend', ['expires_at' => now()->subDay()->toDateTimeString()])
            ->assertHasActionErrors(['expires_at']);

        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])
            ->callAction('extend', ['expires_at' => now()->addYear()->toDateTimeString()])
            ->assertNotified(__('license_panel.actions.extend.done'));

        expect($license->refresh()->expires_at->isFuture())->toBeTrue();
    });

    it('suspends only active licenses in bulk', function () {
        actAs('admin');
        $active = newLicense();
        $suspended = newLicense(['status' => LicenseStatus::Suspended]);

        Livewire::test(ListLicenses::class)
            ->selectTableRecords([$active->getKey(), $suspended->getKey()])
            ->callAction(TestAction::make('bulkSuspend')->table()->bulk(), ['status_reason' => 'toplu']);

        expect($active->refresh()->status)->toBe(LicenseStatus::Suspended)
            ->and($suspended->refresh()->status_reason)->toBeNull();
    });

    it('allows deleting a revoked license without active bindings but not an active one', function () {
        actAs('admin');
        $active = newLicense();
        $revoked = newLicense(['status' => LicenseStatus::Revoked]);

        expect(auth()->user()->can('delete', $active))->toBeFalse()
            ->and(auth()->user()->can('delete', $revoked))->toBeTrue();
    });
});

describe('list', function () {
    it('shows licenses with search by key hint and customer name', function () {
        actAs('admin');
        $first = newLicense();
        $second = newLicense();

        Livewire::test(ListLicenses::class)
            ->assertCanSeeTableRecords([$first, $second])
            ->searchTable($first->key_hint)
            ->assertCanSeeTableRecords([$first])
            ->assertCanNotSeeTableRecords([$second])
            ->searchTable($second->customer->name)
            ->assertCanSeeTableRecords([$second]);
    });

    it('filters by status, expiry and never-checked', function () {
        actAs('admin');
        $active = newLicense(['last_check_at' => now()]);
        $suspended = newLicense(['status' => LicenseStatus::Suspended]);
        $expiring = newLicense(['expires_at' => now()->addDays(10)]);

        Livewire::test(ListLicenses::class)
            ->filterTable('status', [LicenseStatus::Suspended->value])
            ->assertCanSeeTableRecords([$suspended])
            ->assertCanNotSeeTableRecords([$active])
            ->resetTableFilters()
            ->filterTable('expiring', true)
            ->assertCanSeeTableRecords([$expiring])
            ->assertCanNotSeeTableRecords([$suspended])
            ->resetTableFilters()
            ->filterTable('never_checked', true)
            ->assertCanNotSeeTableRecords([$active])
            ->assertCanSeeTableRecords([$suspended, $expiring]);
    });

    it('saves, applies and deletes a filter set owned by the user', function () {
        $admin = actAs('admin');
        $suspended = newLicense(['status' => LicenseStatus::Suspended]);
        $active = newLicense();

        Livewire::test(ListLicenses::class)
            ->filterTable('status', [LicenseStatus::Suspended->value])
            ->callAction('saveFilter', ['name' => 'Askıdakiler']);

        $saved = SavedFilter::query()->where('user_id', $admin->getKey())->where('scope', 'licenses')->sole();

        Livewire::test(ListLicenses::class)
            ->callAction('applySavedFilter', ['filter' => $saved->public_id])
            ->assertCanSeeTableRecords([$suspended])
            ->assertCanNotSeeTableRecords([$active]);

        Livewire::test(ListLicenses::class)
            ->callAction('deleteSavedFilter', ['filter' => $saved->public_id]);

        expect(SavedFilter::query()->count())->toBe(0);
    });

    it('does not run per-row queries (no N+1)', function () {
        actAs('admin');
        License::factory()->count(3)->create();

        DB::enableQueryLog();
        Livewire::test(ListLicenses::class)->assertSuccessful();
        $few = count(DB::getQueryLog());
        DB::flushQueryLog();

        License::factory()->count(12)->create();
        DB::flushQueryLog();
        Livewire::test(ListLicenses::class)->assertSuccessful();
        $many = count(DB::getQueryLog());

        expect($many)->toBeLessThanOrEqual($few + 2);
    });

    it('never renders the raw key anywhere on the list or detail pages', function () {
        actAs('admin');
        $license = newLicense();

        Livewire::test(ListLicenses::class)->assertDontSee($license->key);
        Livewire::test(ViewLicense::class, ['record' => $license->getRouteKey()])->assertDontSee($license->key);
    });
});

describe('module exceptions', function () {
    it('adds a module exception once per module and reports duplicates', function () {
        actAs('admin');
        $license = newLicense();
        $module = Module::create(['key' => 'crm', 'name' => ['en' => 'CRM']]);

        $component = Livewire::test(ModulesRelationManager::class, ['ownerRecord' => $license, 'pageClass' => ViewLicense::class])
            ->callAction(TestAction::make('create')->table(), ['module_id' => $module->getKey(), 'effect' => 'grant']);
        $component->assertHasNoFormErrors();

        expect(LicenseModule::query()->where('license_id', $license->getKey())->count())->toBe(1)
            ->and(LicenseModule::query()->sole()->source->value)->toBe('manual');

        Livewire::test(ModulesRelationManager::class, ['ownerRecord' => $license, 'pageClass' => ViewLicense::class])
            ->callAction(TestAction::make('create')->table(), ['module_id' => $module->getKey(), 'effect' => 'deny'])
            ->assertHasActionErrors(['module_id']);
    });
});
