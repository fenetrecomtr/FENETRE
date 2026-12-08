<?php

use App\Enums\Licensing\CheckOutcome;
use App\Models\LicenseCheckLog;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

it('limits activation attempts per ip and key and answers 429 with Retry-After', function () {
    config(['licensing.limits.activate_per_minute' => 2]);
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $this->callLicense('activate', $body)->assertOk();
    $this->callLicense('activate', $body)->assertOk();
    $blocked = $this->callLicense('activate', $body);

    $blocked->assertStatus(429)->assertJsonPath('error.code', 'rate_limited');
    expect((int) $blocked->headers->get('Retry-After'))->toBeGreaterThan(0)
        ->and($blocked->json())->not->toHaveKey('payload');
});

it('counts different keys independently', function () {
    config(['licensing.limits.activate_per_minute' => 1]);
    $first = $this->makeLicense();
    $second = $this->makeLicense();

    $this->callLicense('activate', ['key' => $first->key, 'domain' => 'one.example.test'])->assertOk();
    $this->callLicense('activate', ['key' => $second->key, 'domain' => 'two.example.test'])->assertOk();
    $this->callLicense('activate', ['key' => $first->key, 'domain' => 'one.example.test'])->assertStatus(429);
});

it('limits checks per key per hour', function () {
    config(['licensing.limits.check_per_hour' => 2]);
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $this->callLicense('check', $body)->assertOk();
    $this->callLicense('check', $body)->assertOk();
    $this->callLicense('check', $body)->assertStatus(429);
    $this->callLicense('activate', $body)->assertOk();
});

it('applies the global per ip limit', function () {
    config(['licensing.limits.global_per_minute' => 2]);
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $this->callLicense('check', $body)->assertOk();
    $this->callLicense('check', $body)->assertOk();
    $this->callLicense('check', $body)->assertStatus(429);
});

it('brakes repeated invalid answers but never counts valid ones', function () {
    config(['licensing.limits.invalid_per_minute' => 2]);
    $license = $this->makeLicense();
    $this->callLicense('activate', ['key' => $license->key, 'domain' => 'erp.example.test'])->assertOk();

    foreach (range(1, 4) as $_) {
        $this->callLicense('check', ['key' => $license->key, 'domain' => 'erp.example.test'])->assertOk();
    }

    $this->callLicense('check', ['key' => 'AAAAA-AAAAA-AAAAA-AAAAA-AAAAA', 'domain' => 'erp.example.test'])->assertOk();
    $this->callLicense('check', ['key' => 'BBBBB-BBBBB-BBBBB-BBBBB-BBBBB', 'domain' => 'erp.example.test'])->assertOk();
    $this->callLicense('check', ['key' => 'CCCCC-CCCCC-CCCCC-CCCCC-CCCCC', 'domain' => 'erp.example.test'])->assertStatus(429);
});

it('writes the rate limited log row at most once a minute per ip', function () {
    config(['licensing.limits.check_per_hour' => 1]);
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $this->callLicense('check', $body)->assertOk();
    foreach (range(1, 5) as $_) {
        $this->callLicense('check', $body)->assertStatus(429);
    }

    expect(LicenseCheckLog::query()->where('outcome', CheckOutcome::RateLimited)->count())->toBe(1);

    $this->travel(2)->minutes();
    $this->callLicense('check', $body)->assertStatus(429);

    expect(LicenseCheckLog::query()->where('outcome', CheckOutcome::RateLimited)->count())->toBe(2);
});
