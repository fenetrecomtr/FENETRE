<?php

use App\Models\Customer;
use App\Models\Module;
use App\Models\Plan;
use App\Models\SeoTextFile;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/** Kayıt durumu değişmezleri Sahip için de geçerlidir: `Gate::before` yalnızca "izin var" anlamı taşır. */
beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
});

it('does not let the owner delete a module that belongs to a plan', function () {
    $module = Module::create(['key' => 'crm', 'name' => ['tr' => 'CRM'], 'is_active' => true]);
    $plan = Plan::create(['code' => 'basic', 'name' => ['tr' => 'Temel'], 'description' => ['tr' => 'Açıklama'], 'is_active' => true]);
    $plan->modules()->attach($module);

    expect(Gate::forUser($this->owner)->allows('delete', $module))->toBeFalse()
        ->and(fn () => Gate::forUser($this->owner)->authorize('delete', $module))->toThrow(AuthorizationException::class);

    $plan->modules()->detach($module);

    expect(Gate::forUser($this->owner)->allows('delete', $module))->toBeTrue();
});

it('lets the owner permanently delete or restore only records in the trash', function () {
    $customer = Customer::create(['type' => 'individual', 'name' => 'A', 'locale' => 'tr']);

    expect(Gate::forUser($this->owner)->allows('forceDelete', $customer))->toBeFalse()
        ->and(Gate::forUser($this->owner)->allows('restore', $customer))->toBeFalse();

    $customer->delete();

    expect(Gate::forUser($this->owner)->allows('forceDelete', $customer))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('restore', $customer))->toBeTrue();
});

it('does not let the owner delete a fixed SEO text file', function () {
    $robots = SeoTextFile::query()->where('path', 'robots.txt')->firstOrFail();

    expect(Gate::forUser($this->owner)->allows('delete', $robots))->toBeFalse();
});

it('never allows permanent deletion of a user account, even for the owner', function () {
    $user = User::factory()->viewer()->create();

    expect(Gate::forUser($this->owner)->allows('forceDelete', $user))->toBeFalse();
});

it('still lets the active owner pass permission abilities and non-state abilities', function () {
    $module = Module::create(['key' => 'crm', 'name' => ['tr' => 'CRM'], 'is_active' => true]);

    expect(Gate::forUser($this->owner)->allows('settings_pwa.manage_critical'))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('update', $module))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('delete', $module))->toBeTrue()
        ->and(Gate::forUser($this->owner)->allows('deleteAny', Module::class))->toBeTrue();
});

it('keeps an inactive owner out of record-state abilities as well', function () {
    $inactive = User::factory()->owner()->create(['is_active' => false]);
    $module = Module::create(['key' => 'crm', 'name' => ['tr' => 'CRM'], 'is_active' => true]);

    expect(Gate::forUser($inactive)->allows('delete', $module))->toBeFalse();
});
