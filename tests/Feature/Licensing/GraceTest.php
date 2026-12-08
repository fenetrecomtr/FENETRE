<?php

use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(function () {
    $this->bootLicenseServer();
    $this->travelTo(now()->startOfSecond());
});
afterEach(fn () => $this->shutdownLicenseServer());

it('slides the grace window from now using the license grace days', function () {
    $license = $this->makeLicense(['grace_days' => 10, 'expires_at' => now()->addYear()]);

    $payload = $this->answer('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect($payload['grace_ends_at'])->toBe(now()->addDays(10)->utc()->toIso8601String())
        ->and($payload['expires_at'])->toBe(now()->addYear()->utc()->toIso8601String());
});

it('falls back to the configured default when the license has no grace days', function () {
    config(['licensing.defaults.grace_days' => 4]);
    $license = $this->makeLicense();

    $payload = $this->answer('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect($payload['grace_ends_at'])->toBe(now()->addDays(4)->utc()->toIso8601String());
});

it('never lets grace outlive the license expiry', function () {
    $license = $this->makeLicense(['grace_days' => 30, 'expires_at' => now()->addDays(2)]);

    $payload = $this->answer('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect($payload['grace_ends_at'])->toBe(now()->addDays(2)->utc()->toIso8601String());
});

it('reports a perpetual license with a null expiry', function () {
    $license = $this->makeLicense();

    $payload = $this->answer('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect($payload['expires_at'])->toBeNull()->and($payload['grace_ends_at'])->not->toBeNull();
});

it('stamps a fresh server time on every answer', function () {
    $license = $this->makeLicense();
    $body = ['key' => $license->key, 'domain' => 'erp.example.test'];

    $first = $this->answer('activate', $body)['server_time'];
    $this->travel(10)->minutes();
    $second = $this->answer('activate', $body)['server_time'];

    expect($second)->not->toBe($first);
});
