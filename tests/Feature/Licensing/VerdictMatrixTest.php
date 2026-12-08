<?php

use App\Enums\Licensing\LicenseStatus;
use App\Models\License;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

const VERDICT_DOMAIN = 'erp.example.test';

it('answers invalid for unknown keys on both endpoints and still signs the answer', function (string $path) {
    $payload = $this->answer($path, ['key' => 'ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ', 'domain' => VERDICT_DOMAIN]);

    expect($payload['status'])->toBe('invalid')->and($payload['entitlements'])->toBe([]);
})->with(['activate', 'check']);

it('maps every license state to the contract verdict', function (array $state, string $expected) {
    $license = $this->makeLicense($state);

    $payload = $this->answer('activate', ['key' => $license->key, 'domain' => VERDICT_DOMAIN]);

    expect($payload['status'])->toBe($expected);
})->with([
    'revoked' => [['status' => LicenseStatus::Revoked], 'invalid'],
    'suspended' => [['status' => LicenseStatus::Suspended], 'suspended'],
    'expired' => [['expires_at' => fn () => now()->subMinute()], 'expired'],
    'active' => [[], 'active'],
]);

it('treats a soft deleted license as invalid', function () {
    $license = $this->makeLicense();
    $license->delete();

    expect($this->answer('activate', ['key' => $license->key, 'domain' => VERDICT_DOMAIN])['status'])->toBe('invalid');
});

it('applies the documented precedence between conflicting states', function () {
    $revokedAndSuspended = $this->makeLicense(['status' => LicenseStatus::Revoked, 'expires_at' => now()->subDay()]);
    $suspendedAndExpired = $this->makeLicense(['status' => LicenseStatus::Suspended, 'expires_at' => now()->subDay()]);
    $expiredUnbound = $this->makeLicense(['expires_at' => now()->subDay()]);

    expect($this->answer('check', ['key' => $revokedAndSuspended->key, 'domain' => VERDICT_DOMAIN])['status'])->toBe('invalid')
        ->and($this->answer('check', ['key' => $suspendedAndExpired->key, 'domain' => VERDICT_DOMAIN])['status'])->toBe('suspended')
        ->and($this->answer('check', ['key' => $expiredUnbound->key, 'domain' => VERDICT_DOMAIN])['status'])->toBe('expired');
});

it('leaves entitlements empty and grace unset for every inactive answer', function (array $state) {
    $license = $this->makeLicense($state);

    $payload = $this->answer('activate', ['key' => $license->key, 'domain' => VERDICT_DOMAIN]);

    expect($payload['entitlements'])->toBe([])
        ->and($payload['grace_ends_at'])->toBeNull()
        ->and($payload['expires_at'])->toBeNull();
})->with([
    'suspended' => [['status' => LicenseStatus::Suspended]],
    'revoked' => [['status' => LicenseStatus::Revoked]],
    'expired' => [['expires_at' => fn () => now()->subDay()]],
]);

it('honours the renewal courtesy period before declaring expiry', function () {
    config(['licensing.defaults.renewal_courtesy_days' => 2]);
    $license = $this->makeLicense(['expires_at' => now()->subDay()]);

    expect($this->answer('activate', ['key' => $license->key, 'domain' => VERDICT_DOMAIN])['status'])->toBe('active');
});

it('records the last check result on the license', function () {
    $license = $this->makeLicense();
    $this->answer('activate', ['key' => $license->key, 'domain' => VERDICT_DOMAIN]);

    $fresh = License::query()->find($license->getKey());

    expect($fresh->last_check_verdict->value)->toBe('active')->and($fresh->last_check_at)->not->toBeNull();
});
