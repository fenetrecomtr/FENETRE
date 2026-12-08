<?php

use App\Models\LicenseActivation;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

it('echoes a nonce verbatim and omits the field when none was sent', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $withNonce = $this->answer('activate', [...$body, 'nonce' => 'abc-123_XYZ']);
    $without = $this->answer('check', $body);

    expect($withNonce['nonce'])->toBe('abc-123_XYZ')->and($without)->not->toHaveKey('nonce');
});

it('does not change the outcome when the same request is replayed', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $first = $this->answer('activate', $body);
    $replay = $this->answer('activate', $body);

    expect($replay['status'])->toBe($first['status'])
        ->and($replay['entitlements'])->toBe($first['entitlements'])
        ->and(LicenseActivation::query()->count())->toBe(1);
});

it('gives each answer its own request id', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    expect($this->answer('activate', $body)['request_id'])->not->toBe($this->answer('activate', $body)['request_id']);
});

it('does not grant anything to a replayed request after the license was suspended', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];
    $this->answer('activate', $body);

    $license->forceFill(['status' => 'suspended'])->save();

    expect($this->answer('activate', $body)['status'])->toBe('suspended');
});
