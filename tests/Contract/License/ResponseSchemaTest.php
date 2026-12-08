<?php

use App\Enums\Licensing\LicenseStatus;
use Tests\Contract\ContractTestCase;
use Tests\Contract\Support\ClientRules;

uses(ContractTestCase::class);

/*
| ERP-lisans sözleşmesi: beş ucun cevap şemaları. Her cevap bağımsız istemci doğrulayıcısından (imza + bağ + şema) geçer.
*/

it('answers every endpoint with a signed answer the client accepts', function (string $action) {
    $this->publishRelease('1.1.0');

    $payload = $this->verified($this->envelope($action), $action);

    expect($payload['status'])->toBe('active')
        ->and(array_keys($payload))->toContain('action', 'status', 'key_hash', 'domain', 'server_time');
})->with(array_keys(ClientRules::ACTIONS));

it('maps every license state to a status value the client knows', function (array $state, string $expected) {
    $license = $this->makeLicense($state);
    $domain = 'status.example.test';

    foreach (['activate', 'check'] as $action) {
        $envelope = $this->envelope($action, $this->bodyFor($action, $license, $domain));
        $payload = $this->verified($envelope, $action, $license->key, $domain);

        expect($payload['status'])->toBe($expected)->and($payload['status'])->not->toBe('pending');
    }
})->with([
    'active' => [[], 'active'],
    'suspended' => [['status' => LicenseStatus::Suspended], 'suspended'],
    'revoked answers invalid' => [['status' => LicenseStatus::Revoked], 'invalid'],
    'expired' => [['expires_at' => fn () => now()->subDay()], 'expired'],
]);

it('answers invalid for an unknown key and domain_mismatch for a second domain', function () {
    $unknown = ['key' => 'ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ', 'domain' => 'unknown.example.test'];

    expect($this->verified($this->envelope('activate', $unknown), 'activate', $unknown['key'], $unknown['domain'])['status'])->toBe('invalid');

    $other = 'second.example.test';
    $mismatch = $this->verified($this->envelope('activate', $this->bodyFor('activate', domain: $other)), 'activate', domain: $other);

    expect($mismatch['status'])->toBe('domain_mismatch')->and($mismatch['entitlements'])->toBe([]);
});

it('keeps update answers free of release fields when there is no newer release or the license is inactive', function (string $action) {
    $payload = $this->verified($this->envelope($action), $action);

    expect($payload)->not->toHaveKeys(['version', 'sha256', 'size', 'url']);

    $suspended = $this->makeLicense(['status' => LicenseStatus::Suspended]);
    $this->publishRelease('1.1.0');
    $inactive = $this->verified($this->envelope($action, $this->bodyFor($action, $suspended, 'inactive.example.test')), $action, $suspended->key, 'inactive.example.test');

    expect($inactive['status'])->toBe('suspended')->and($inactive)->not->toHaveKeys(['version', 'sha256', 'size', 'url']);
})->with(['update/check', 'update/download']);

it('adds the package link only to update/download and keeps it on the server origin', function () {
    $this->publishRelease('1.1.0');

    $check = $this->verified($this->envelope('update/check'), 'update/check');
    $download = $this->verified($this->envelope('update/download'), 'update/download');

    expect($check)->toHaveKeys(['version', 'sha256', 'size'])->not->toHaveKey('url')
        ->and($download)->toHaveKeys(['version', 'sha256', 'size', 'url', 'url_expires_at'])
        ->and($download['version'])->toBe('1.1.0')
        ->and($download['sha256'])->toBe($check['sha256']);
});

it('returns a purchase url only for an active license on a secure address', function () {
    $this->makeModule('hr');

    $with = $this->verified($this->envelope('module/request'), 'module/request');

    config(['licensing.defaults.purchase_url' => null]);
    $without = $this->verified($this->envelope('module/request'), 'module/request');

    expect($with)->toHaveKey('url')->and($with['url'])->toStartWith('https://')
        ->and($without)->not->toHaveKey('url');

    config(['licensing.defaults.purchase_url' => 'http://store.example.test/buy']);
    $insecure = $this->verified($this->envelope('module/request'), 'module/request');

    expect($insecure)->not->toHaveKey('url');
});

it('lists only module keys, never core, sorted and unique, for an active license', function () {
    foreach (['hr', 'accounting', 'production'] as $key) {
        $this->attachToPlan($this->license->plan, [$this->makeModule($key)]);
    }

    $payload = $this->verified($this->envelope('check'), 'check');

    expect($payload['entitlements'])->toBe(['accounting', 'hr', 'production'])
        ->and($payload['entitlements'])->not->toContain('core');
});

it('echoes the client nonce and carries the key id and request id', function () {
    $body = $this->bodyFor('check') + ['nonce' => 'abc123nonce'];
    $response = $this->callLicense('check', $body)->assertOk();
    $payload = $this->verified($response->json(), 'check');

    expect($payload['nonce'])->toBe('abc123nonce')
        ->and($payload['kid'])->toBe($this->signingKey->kid)
        ->and($payload['request_id'])->toBe($response->headers->get('X-Request-Id'));

    $withoutNonce = $this->verified($this->envelope('check'), 'check');

    expect($withoutNonce)->not->toHaveKey('nonce');
});

it('sends no-store json with an envelope of exactly two keys on every endpoint', function (string $action) {
    $response = $this->callLicense($action, $this->bodyFor($action))->assertOk();

    expect(array_keys($response->json()))->toBe(['payload', 'signature'])
        ->and($response->headers->get('Content-Type'))->toContain('application/json')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
})->with(array_keys(ClientRules::ACTIONS));
