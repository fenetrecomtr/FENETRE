<?php

use App\Enums\CustomerType;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\Customer;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Models\LicenseRelease;
use App\Models\Plan;
use App\Services\Licensing\LicenseIssuer;
use App\Services\Licensing\LicenseKeyGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

function issuerSubjects(): array
{
    return [
        Customer::query()->create(['type' => CustomerType::Organization, 'name' => 'Buyer', 'locale' => 'en']),
        Plan::query()->create(['code' => 'issuer-plan', 'name' => ['en' => 'Plan']]),
    ];
}

it('issues a license with a hashed, hinted, encrypted key', function () {
    [$customer, $plan] = issuerSubjects();

    $license = app(LicenseIssuer::class)->issue($customer, $plan, ['expires_at' => now()->addYear(), 'grace_days' => 5]);

    expect($license->key)->toMatch('/^[0-9A-Z-]{29}$/D')
        ->and($license->key_hash)->toBe(app(LicenseKeyGenerator::class)->hash($license->key))
        ->and($license->key_hint)->toBe(substr($license->key, -5))
        ->and($license->status)->toBe(LicenseStatus::Active)
        ->and($license->max_activations)->toBe(1)
        ->and($license->grace_days)->toBe(5)
        ->and($license->public_id)->toHaveLength(26)
        ->and(DB::table('licenses')->value('key'))->not->toContain($license->key);
});

it('takes the default activation slots from the options', function () {
    config(['licensing.defaults.max_activations' => 3]);
    [$customer, $plan] = issuerSubjects();

    expect(app(LicenseIssuer::class)->issue($customer, $plan)->max_activations)->toBe(3);
});

it('rotates the key, invalidating the old one and keeping bindings', function () {
    $license = $this->makeLicense();
    $oldKey = $license->key;
    $this->answer('activate', ['key' => $oldKey, 'domain' => 'erp.example.test']);

    app(LicenseIssuer::class)->rotateKey($license);

    expect($license->key)->not->toBe($oldKey)
        ->and($this->answer('check', ['key' => $oldKey, 'domain' => 'erp.example.test'])['status'])->toBe('invalid')
        ->and($this->answer('check', ['key' => $license->key, 'domain' => 'erp.example.test'])['status'])->toBe('active');
});

it('rejects a duplicate key hash at the database level', function () {
    $license = $this->makeLicense();

    expect(fn () => License::factory()->create(['key_hash' => $license->key_hash]))->toThrow(UniqueConstraintViolationException::class);
});

it('allows a single open module request per license and module', function () {
    $request = LicenseModuleRequest::factory()->create();

    expect(fn () => LicenseModuleRequest::factory()->create(['license_id' => $request->license_id, 'module_id' => $request->module_id]))
        ->toThrow(UniqueConstraintViolationException::class);

    $request->update(['status' => ModuleRequestStatus::Declined]);

    expect(LicenseModuleRequest::factory()->create(['license_id' => $request->license_id, 'module_id' => $request->module_id])->exists)->toBeTrue();
});

it('keeps one exception row per license and module', function () {
    $row = LicenseModule::factory()->create();

    expect(fn () => LicenseModule::factory()->create(['license_id' => $row->license_id, 'module_id' => $row->module_id]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('locks the identity of a published release', function (string $field, mixed $value) {
    $release = LicenseRelease::factory()->published()->create(['version' => '1.0.0', 'sha256' => str_repeat('a', 64), 'package_path' => '1.0.0/1.0.0.zip']);

    expect(fn () => $release->update([$field => $value]))->toThrow(LogicException::class);
})->with([
    ['version', '1.0.1'],
    ['sha256', str_repeat('b', 64)],
    ['package_path', 'x.zip'],
    ['package_size', 5],
    ['min_from_version', '0.9.0'],
]);

it('still lets a published release be withdrawn', function () {
    $release = LicenseRelease::factory()->published()->create();

    $release->update(['status' => 'withdrawn', 'withdrawn_at' => now(), 'withdrawn_reason' => 'bad build']);

    expect($release->fresh()->status->value)->toBe('withdrawn');
});

it('logs license changes to the activity log without secrets', function () {
    $license = $this->makeLicense();
    $license->update(['notes' => 'renewed']);

    $properties = json_encode(Activity::query()->where('subject_type', License::class)->get()->pluck('attribute_changes'));

    expect(Activity::query()->where('log_name', 'licensing')->exists())->toBeTrue()
        ->and($properties)->toContain('renewed')->not->toContain($license->key)->not->toContain('key_hash');
});

it('does not log high frequency check bookkeeping as activity', function () {
    $license = $this->makeLicense();
    Activity::query()->delete();

    $this->answer('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);
    $this->answer('check', ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect(Activity::query()->where('subject_type', License::class)->count())->toBe(0);
});
