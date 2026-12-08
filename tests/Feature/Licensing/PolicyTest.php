<?php

use App\Auth\Permission;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\ReleaseStatus;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseCheckLog;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Models\LicenseRelease;
use App\Models\LicenseSigningKey;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    // Sahip, kayıt durumu denetimlerini `Gate::before` ile aşar (yalnızca silme/geri yükleme politikaya kalır);
    // durum kurallarını sınamak için Yönetici rolü kullanılır.
    $this->owner = User::factory()->owner()->create();
    $this->admin = User::factory()->admin()->create();
    $this->viewer = User::factory()->viewer()->create();
    $this->license = License::factory()->create();
});

it('maps license abilities to the licenses permissions', function () {
    expect(Gate::forUser($this->owner)->allows('viewAny', License::class))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('create', License::class))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('revealKey', $this->license))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('rotateKey', $this->license))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('suspend', $this->license))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('revoke', $this->license))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('releaseActivation', $this->license))->toBeTrue();
});

it('uses the dedicated critical permissions for sensitive license abilities', function () {
    foreach ([Permission::LicensesRevealKey, Permission::LicensesRotateKey, Permission::LicensesRevoke, Permission::LicensesResetActivation] as $permission) {
        expect($permission->isCritical())->toBeTrue();
    }
});

it('denies write abilities to a role that can only view', function () {
    $gate = Gate::forUser($this->viewer);

    expect($gate->denies('revealKey', $this->license))->toBeTrue()
        ->and($gate->denies('rotateKey', $this->license))->toBeTrue()
        ->and($gate->denies('revoke', $this->license))->toBeTrue()
        ->and($gate->denies('suspend', $this->license))->toBeTrue()
        ->and($gate->denies('update', $this->license))->toBeTrue()
        ->and($gate->denies('create', License::class))->toBeTrue()
        ->and($gate->denies('delete', $this->license))->toBeTrue();
});

it('makes a revoked license immutable and deletable only without active bindings', function () {
    $revoked = License::factory()->revoked()->create();
    $gate = Gate::forUser($this->admin);

    expect($gate->denies('update', $revoked))->toBeTrue()
        ->and($gate->denies('rotateKey', $revoked))->toBeTrue()
        ->and($gate->denies('revoke', $revoked))->toBeTrue()
        ->and($gate->denies('suspend', $revoked))->toBeTrue()
        ->and($gate->allows('delete', $revoked))->toBeTrue();

    LicenseActivation::factory()->create(['license_id' => $revoked->getKey()]);

    expect($gate->denies('delete', $revoked))->toBeTrue();
});

it('allows deleting only revoked licenses and never force deleting', function () {
    $gate = Gate::forUser($this->owner);

    expect($gate->denies('delete', $this->license))->toBeTrue();

    $revoked = License::factory()->revoked()->create();
    $revoked->delete();

    expect($gate->allows('restore', $revoked))->toBeTrue()
        ->and($gate->denies('forceDelete', $revoked))->toBeTrue();
});

it('suspends only active licenses', function () {
    $suspended = License::factory()->suspended()->create();

    expect(Gate::forUser($this->admin)->denies('suspend', $suspended))->toBeTrue()
        ->and($suspended->status)->toBe(LicenseStatus::Suspended);
});

it('lets activations be viewed and released only while active, never created or deleted', function () {
    $activation = LicenseActivation::factory()->create(['license_id' => $this->license->getKey()]);
    $released = LicenseActivation::factory()->released()->create(['license_id' => $this->license->getKey()]);
    $gate = Gate::forUser($this->admin);

    expect($gate->allows('view', $activation))->toBeTrue()
        ->and($gate->allows('release', $activation))->toBeTrue()
        ->and($gate->denies('release', $released))->toBeTrue()
        ->and($gate->denies('create', LicenseActivation::class))->toBeTrue()
        ->and($gate->denies('update', $activation))->toBeTrue()
        ->and($gate->denies('delete', $activation))->toBeTrue();
});

it('locks published releases and gates publishing and withdrawing by status', function () {
    $draft = LicenseRelease::factory()->create();
    $published = LicenseRelease::factory()->published()->create();
    $gate = Gate::forUser($this->admin);

    expect($gate->allows('update', $draft))->toBeTrue()
        ->and($gate->allows('delete', $draft))->toBeTrue()
        ->and($gate->allows('publish', $draft))->toBeTrue()
        ->and($gate->denies('withdraw', $draft))->toBeTrue()
        ->and($gate->denies('update', $published))->toBeTrue()
        ->and($gate->denies('delete', $published))->toBeTrue()
        ->and($gate->denies('publish', $published))->toBeTrue()
        ->and($gate->allows('withdraw', $published))->toBeTrue()
        ->and($gate->denies('forceDelete', $draft))->toBeTrue();
});

it('keeps the check log, signing keys and module requests tamper proof', function () {
    $log = LicenseCheckLog::factory()->create();
    $key = LicenseSigningKey::factory()->create();
    $request = LicenseModuleRequest::factory()->create();
    $owner = Gate::forUser($this->owner);
    $admin = Gate::forUser($this->admin);

    expect($owner->allows('view', $log))->toBeTrue()
        ->and($owner->allows('view', $key))->toBeTrue()
        ->and($owner->allows('activate', $key))->toBeTrue()
        ->and($admin->denies('activate', $key))->toBeTrue()
        ->and($admin->denies('update', $log))->toBeTrue()
        ->and($admin->denies('delete', $log))->toBeTrue()
        ->and($admin->denies('create', LicenseSigningKey::class))->toBeTrue()
        ->and($admin->denies('delete', $key))->toBeTrue()
        ->and($admin->allows('update', $request))->toBeTrue()
        ->and($admin->denies('create', LicenseModuleRequest::class))->toBeTrue()
        ->and($admin->denies('delete', $request))->toBeTrue();
});

it('treats per license module exceptions as part of the license', function () {
    $row = LicenseModule::factory()->create(['license_id' => $this->license->getKey()]);

    expect(Gate::forUser($this->owner)->allows('create', LicenseModule::class))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('delete', $row))->toBeTrue()
        ->and(Gate::forUser($this->viewer)->denies('delete', $row))->toBeTrue();
});

it('hides the encrypted key from serialisation and never mass assigns key columns', function () {
    expect(json_encode($this->license))->not->toContain($this->license->key)->not->toContain('key_hash')
        ->and(fn () => License::query()->create(['key' => 'x', 'key_hash' => 'y', 'customer_id' => 1, 'plan_id' => 1]))
        ->toThrow(QueryException::class)
        ->and(ReleaseStatus::Draft->getLabel())->toBeString();
});
