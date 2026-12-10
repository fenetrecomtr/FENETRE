<?php

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseSigningKey;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Licensing\Support\ContractVerifier;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

dataset('license endpoints', ['activate', 'check', 'module/request']);

/** @return array<string, string> */
function contractBody(string $path, string $key, string $domain): array
{
    return $path === 'module/request'
        ? ['key' => $key, 'domain' => $domain, 'module' => 'hr']
        : ['key' => $key, 'domain' => $domain];
}

it('returns a signed envelope that satisfies the client contract', function (string $path) {
    $license = $this->makeLicense();
    $this->callLicense('activate', ['key' => $license->key, 'domain' => 'Erp.EXAMPLE.test'])->assertOk();

    $response = $this->callLicense($path, contractBody($path, $license->key, 'Erp.EXAMPLE.test'))->assertOk();

    expect($response->json())->toHaveKeys(['payload', 'signature'])->and(array_keys($response->json()))->toBe(['payload', 'signature']);

    $payload = ContractVerifier::verify($response->json(), $this->signingKey->public_key_pem, $license->key, 'Erp.EXAMPLE.test', $path);

    expect($payload)->toHaveKeys(['action', 'status', 'key_hash', 'domain', 'kid', 'request_id', 'server_time'])
        ->and($payload['domain'])->toBe('Erp.EXAMPLE.test')
        ->and($payload['action'])->toBe($path)
        ->and($payload['key_hash'])->toBe(hash('sha256', $license->key))
        ->and($payload['kid'])->toBe($this->signingKey->kid)
        ->and($response->headers->get('X-Request-Id'))->toBe($payload['request_id'])
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
})->with('license endpoints');

it('emits typed status payload fields for activate and check', function (string $path) {
    $module = $this->makeModule('hr');
    $license = $this->makeLicense(['expires_at' => now()->addYear()]);
    $this->attachToPlan($license->plan, [$module]);
    $this->callLicense('activate', ['key' => $license->key, 'domain' => 'erp.example.test'])->assertOk();

    $payload = $this->answer($path, ['key' => $license->key, 'domain' => 'erp.example.test']);

    expect($payload['status'])->toBe('active')
        ->and($payload['entitlements'])->toBe(['hr'])
        ->and(strtotime($payload['expires_at']))->toBeInt()
        ->and(strtotime($payload['grace_ends_at']))->toBeInt();
})->with(['activate', 'check']);

it('never produces the client-only pending status', function () {
    $payload = $this->answer('activate', ['key' => 'AAAAA-AAAAA-AAAAA-AAAAA-AAAAA', 'domain' => 'erp.example.test']);

    expect($payload['status'])->toBe('invalid')->and($payload['status'])->not->toBe('pending');
});

it('rejects an envelope whose payload was altered by a single byte', function () {
    $license = $this->makeLicense();
    $envelope = $this->callLicense('activate', ['key' => $license->key, 'domain' => 'erp.example.test'])->json();
    $envelope['payload'] = substr_replace($envelope['payload'], 'X', 5, 1);

    ContractVerifier::verify($envelope, $this->signingKey->public_key_pem, $license->key, 'erp.example.test');
})->throws(RuntimeException::class, 'signature');

it('rejects answers signed by another key, bound to another domain or action', function () {
    $license = $this->makeLicense();
    $this->callLicense('activate', ['key' => $license->key, 'domain' => 'erp.example.test'])->assertOk();
    $envelope = $this->callLicense('module/request', ['key' => $license->key, 'domain' => 'erp.example.test', 'module' => 'hr'])->json();
    $other = $this->installKey('test-other', SigningKeyStatus::Retired);

    $verify = fn (string $key, string $domain, string $action, ?string $pem = null) => ContractVerifier::verify(
        $envelope, $pem ?? $this->signingKey->public_key_pem, $key, $domain, $action,
    );

    expect(fn () => $verify($license->key, 'erp.example.test', 'module/request', $other->public_key_pem))->toThrow(RuntimeException::class, 'signature')
        ->and(fn () => $verify($license->key, 'other.example.test', 'module/request'))->toThrow(RuntimeException::class, 'domain')
        ->and(fn () => $verify($license->key, 'erp.example.test', 'update/check'))->toThrow(RuntimeException::class, 'action')
        ->and(fn () => $verify('another-key', 'erp.example.test', 'module/request'))->toThrow(RuntimeException::class, 'key_hash')
        ->and($verify($license->key, 'erp.example.test', 'module/request'))->toBeArray();
});

it('rejects an answer whose server time is outside the allowed window', function () {
    $license = $this->makeLicense();
    $envelope = $this->callLicense('activate', ['key' => $license->key, 'domain' => 'erp.example.test'])->json();

    ContractVerifier::verify($envelope, $this->signingKey->public_key_pem, $license->key, 'erp.example.test', null, now()->addDays(2));
})->throws(RuntimeException::class, 'server_time');

it('exposes only the public part of the signing key', function () {
    $privateColumns = array_filter(Schema::getColumnListing('license_signing_keys'), fn (string $column): bool => str_contains($column, 'private'));
    $json = LicenseSigningKey::query()->first()->toJson();

    // Özel anahtar için sütun yoktur; serileştirilen kayıtta yalnız genel anahtar bulunur.
    expect($privateColumns)->toBe([])
        ->and($json)->toContain('PUBLIC KEY')
        ->and($json)->not->toContain('PRIVATE KEY');
});
