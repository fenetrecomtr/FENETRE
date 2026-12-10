<?php

use App\Enums\Licensing\ActivationStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\SigningKeyStatus;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseCheckLog;
use App\Services\Licensing\Exceptions\SigningKeyException;
use App\Services\Licensing\KeyRotation\KeyRotationException;
use App\Services\Licensing\KeyRotation\KeyRotationService;
use App\Services\Licensing\LicenseKeyGenerator;
use App\Services\Licensing\LicenseTransitions;
use App\Services\Licensing\SigningKeyManager;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

const LAPSED_DOMAIN = 'erp.example.test';

it('releases every domain binding when a license is revoked so the domain is not locked forever', function () {
    $old = $this->makeLicense();
    $this->answer('activate', ['key' => $old->key, 'domain' => LAPSED_DOMAIN]);

    app(LicenseTransitions::class)->revoke($old, 'iade');

    $binding = LicenseActivation::query()->sole();
    expect($binding->status)->toBe(ActivationStatus::Released)->and($binding->release_reason)->toBe('license_revoked');

    $new = $this->makeLicense();
    expect($this->answer('activate', ['key' => $new->key, 'domain' => LAPSED_DOMAIN])['status'])->toBe('active');
});

it('lets a new license take over the domain of a revoked license that still holds an active binding', function () {
    $old = $this->makeLicense();
    $this->answer('activate', ['key' => $old->key, 'domain' => LAPSED_DOMAIN]);
    License::query()->whereKey($old->getKey())->update(['status' => LicenseStatus::Revoked]);

    $new = $this->makeLicense();

    expect($this->answer('activate', ['key' => $new->key, 'domain' => LAPSED_DOMAIN])['status'])->toBe('active')
        ->and(LicenseActivation::query()->where('license_id', $old->getKey())->sole()->status)->toBe(ActivationStatus::Released)
        ->and(LicenseActivation::query()->where('license_id', $new->getKey())->sole()->status)->toBe(ActivationStatus::Active);
});

it('lets a new license take over the domain of an expired license', function () {
    $old = $this->makeLicense();
    $this->answer('activate', ['key' => $old->key, 'domain' => LAPSED_DOMAIN]);
    License::query()->whereKey($old->getKey())->update(['expires_at' => now()->subDay()]);

    $new = $this->makeLicense();

    expect($this->answer('activate', ['key' => $new->key, 'domain' => LAPSED_DOMAIN])['status'])->toBe('active');
});

it('still protects the domain of a healthy license from another license', function () {
    $holder = $this->makeLicense();
    $this->answer('activate', ['key' => $holder->key, 'domain' => LAPSED_DOMAIN]);

    $other = $this->makeLicense();

    expect($this->answer('activate', ['key' => $other->key, 'domain' => LAPSED_DOMAIN])['status'])->toBe('domain_mismatch')
        ->and(LicenseActivation::query()->where('license_id', $holder->getKey())->sole()->status)->toBe(ActivationStatus::Active);
});

it('keeps a suspended license bound to its domain', function () {
    $holder = $this->makeLicense();
    $this->answer('activate', ['key' => $holder->key, 'domain' => LAPSED_DOMAIN]);
    License::query()->whereKey($holder->getKey())->update(['status' => LicenseStatus::Suspended]);

    $other = $this->makeLicense();

    expect($this->answer('activate', ['key' => $other->key, 'domain' => LAPSED_DOMAIN])['status'])->toBe('domain_mismatch');
});

it('refuses to activate a next key whose private file is missing even with force', function () {
    $next = $this->installKey('test-next', SigningKeyStatus::Next, '2.0.0');
    unlink($this->keysDirectory.'/test-next.pem');

    expect(fn () => app(SigningKeyManager::class)->activate($next, force: true))->toThrow(SigningKeyException::class)
        ->and(fn () => app(KeyRotationService::class)->complete($next, force: true))->toThrow(KeyRotationException::class)
        ->and(app(SigningKeyManager::class)->activeKey()->kid)->toBe('test-active')
        ->and($next->fresh()->status)->toBe(SigningKeyStatus::Next);
});

it('refuses to activate a next key whose file does not match the stored public key', function () {
    $next = $this->installKey('test-next', SigningKeyStatus::Next, '2.0.0');
    $next->update(['fingerprint' => str_repeat('0', 64)]);

    expect(fn () => app(SigningKeyManager::class)->activate($next, force: true))->toThrow(SigningKeyException::class);
});

it('refuses to activate a next key with loose file permissions', function () {
    $next = $this->installKey('test-next', SigningKeyStatus::Next, '2.0.0');
    chmod($this->keysDirectory.'/test-next.pem', 0644);

    expect(app(SigningKeyManager::class)->isUsable($next))->toBeFalse();
});

it('counts only active unexpired licenses as blocking and reports idle ones separately', function () {
    $next = $this->installKey('test-next', SigningKeyStatus::Next, '2.0.0');
    License::factory()->count(2)->create();
    License::factory()->suspended()->create();
    License::factory()->expired()->create();
    License::factory()->revoked()->create();
    $manager = app(SigningKeyManager::class);

    expect($manager->remainingLicenseCount($next))->toBe(2)
        ->and($manager->idleLicenseCount($next))->toBe(2)
        ->and($manager->strandedLicenses($next)->count())->toBe(4);

    // Yalnız etkin lisanslar bittiyse askıdakiler rotasyonu engellemez.
    License::query()->where('status', LicenseStatus::Active)->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->update(['signing_key_id' => $next->getKey()]);

    expect($manager->activate($next)->status)->toBe(SigningKeyStatus::Active);
});

it('hashes the raw key the client sent, so a key with surrounding spaces is not silently trimmed', function () {
    $license = $this->makeLicense();
    $padded = ' '.$license->key.' ';

    $response = $this->callLicense('activate', ['key' => $padded, 'domain' => LAPSED_DOMAIN]);

    // Ham değer özetlenir (kırpılmaz): bu anahtar kayıtlı olmadığından geçersizdir; cevap yine imzalı ve sızıntısızdır.
    expect($response->json('payload'))->toContain(hash('sha256', $padded))
        ->and($response->json('payload'))->not->toContain(hash('sha256', $license->key));
});

it('shares one limiter bucket per address for malformed keys so random keys cannot bloat the limiter table', function () {
    $generator = app(LicenseKeyGenerator::class);

    expect($generator->looksValid($generator->generate()))->toBeTrue()
        ->and($generator->looksValid('not-a-key'))->toBeFalse()
        ->and($generator->looksValid(' '.$generator->generate()))->toBeFalse();

    // 6 farklı biçimsiz anahtar, aynı IP için TEK `check` kovasını paylaşır: saatlik sınır (burada 3) 4. çağrıda dolar; 6 çağrının 3'ü reddedilir.
    config(['licensing.limits.check_per_hour' => 3]);

    $statuses = collect(range(1, 6))->map(fn (int $i): int => $this->callLicense('check', ['key' => 'garbage-'.$i, 'domain' => LAPSED_DOMAIN])->status());

    expect($statuses->filter(fn (int $status): bool => $status === 429)->count())->toBe(3);

    // Üretilen biçime uyan farklı anahtarların her biri kendi kovasını kullanır.
    $statuses = collect(range(1, 6))->map(fn () => $this->callLicense('check', ['key' => $generator->generate(), 'domain' => LAPSED_DOMAIN])->status());

    expect($statuses->filter(fn (int $status): bool => $status === 429)->count())->toBe(0);
});

it('writes at most a handful of validation-failure log rows per address per minute', function () {
    foreach (range(1, 12) as $i) {
        $this->callLicense('check', ['domain' => LAPSED_DOMAIN]);
    }

    expect(LicenseCheckLog::query()->where('outcome', 'validation_failed')->count())->toBe(5);

    RateLimiter::clear('license:validation-log:127.0.0.1');
});
