<?php

use App\Enums\Licensing\CheckOutcome;
use App\Enums\Licensing\LicenseEndpoint;
use App\Models\LicenseCheckLog;
use Tests\Feature\Licensing\Update\UpdateScenario;

uses(UpdateScenario::class);

beforeEach(fn () => $this->bootScenario());
afterEach(fn () => $this->shutdownScenario());

it('offers the published version with its digest and size on update/check', function () {
    $release = $this->publishRelease('1.1.0');

    $payload = $this->updateAnswer('update/check');

    expect($payload)->toMatchArray(['action' => 'update/check', 'status' => 'active', 'version' => '1.1.0', 'sha256' => $release->sha256, 'size' => $release->package_size])
        ->and($payload)->not->toHaveKey('url')
        ->and($payload['domain'])->toBe('Erp.EXAMPLE.test');
});

it('omits the version when nothing newer is published', function () {
    $this->publishRelease('1.1.0');

    $payload = $this->updateAnswer('update/check', '1.1.0');

    expect($payload['status'])->toBe('active')->and($payload)->not->toHaveKeys(['version', 'sha256', 'size']);
});

it('omits the version when no release exists at all', function () {
    expect($this->updateAnswer('update/download'))->not->toHaveKeys(['version', 'url']);
});

it('returns a signed, short-lived, same-origin link on update/download within the five minute window', function () {
    $release = $this->publishRelease('1.1.0');

    $payload = $this->updateAnswer('update/download', window: 300);

    expect($payload)->toMatchArray(['action' => 'update/download', 'version' => '1.1.0', 'sha256' => $release->sha256, 'size' => $release->package_size])
        ->and($payload['url'])->toStartWith(rtrim(config('app.url'), '/').'/'.config('licensing.route_prefix').'/update/package/')
        ->and($payload['url'])->toContain('signature=')->not->toContain('\\')
        ->and(parse_url($payload['url'], PHP_URL_USER))->toBeNull()
        ->and(strtotime($payload['url_expires_at']))->toBeGreaterThan(time())->toBeLessThanOrEqual(time() + 3600);
});

it('echoes the nonce and the request id like the other endpoints', function () {
    $this->publishRelease('1.1.0');

    $response = $this->callLicense('update/check', ['key' => $this->license->key, 'domain' => self::DOMAIN, 'version' => '1.0.0', 'nonce' => 'abc_123-XY'])->assertOk();
    $payload = json_decode($response->json('payload'), true);

    expect($payload['nonce'])->toBe('abc_123-XY')
        ->and($payload['request_id'])->toBe($response->headers->get('X-Request-Id'))
        ->and($payload['kid'])->toBe($this->signingKey->kid);
});

it('rejects update calls for an inactive license without revealing a version', function (string $action, array $state) {
    $this->publishRelease('1.1.0');
    $this->license->forceFill($state)->save();

    $payload = $this->updateAnswer($action);

    expect($payload['status'])->not->toBe('active')->and($payload)->not->toHaveKeys(['version', 'sha256', 'url']);
})->with(['update/check', 'update/download'])->with([
    'suspended' => [['status' => 'suspended']],
    'revoked' => [['status' => 'revoked']],
    'expired' => [['expires_at' => now()->subDay()]],
]);

it('reports domain mismatch for an unbound domain and never binds on update calls', function () {
    $this->publishRelease('1.1.0');

    $response = $this->callLicense('update/check', ['key' => $this->license->key, 'domain' => 'other.example.test', 'version' => '1.0.0'])->assertOk();
    $payload = json_decode($response->json('payload'), true);

    expect($payload['status'])->toBe('domain_mismatch')->and($payload)->not->toHaveKey('version')
        ->and($this->license->activations()->count())->toBe(1);
});

it('answers an unknown key with invalid and no version', function () {
    $this->publishRelease('1.1.0');

    $payload = $this->updateAnswer('update/check', key: 'AAAAA-AAAAA-AAAAA-AAAAA-AAAAA');

    expect($payload['status'])->toBe('invalid')->and($payload)->not->toHaveKey('version');
});

it('records the reported version on the license and its activation', function () {
    $this->updateAnswer('update/check', '1.0.4');

    expect($this->license->fresh()->reported_version)->toBe('1.0.4')
        ->and($this->activation->fresh()->reported_version)->toBe('1.0.4');
});

it('validates the request body', function (array $body) {
    $this->callLicense('update/check', $body + ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed');
})->with([
    'missing version' => [[]],
    'not semver' => [['version' => '1.0']],
    'prefixed' => [['version' => 'v1.0.0']],
    'four parts' => [['version' => '1.0.0.1']],
    'non string' => [['version' => 100]],
]);

it('answers other methods with 405 and logs update calls with the release', function () {
    $release = $this->publishRelease('1.1.0');

    $this->getJson('/'.config('licensing.route_prefix').'/update/check')->assertStatus(405);
    $this->updateAnswer('update/download');

    $log = LicenseCheckLog::query()->where('endpoint', LicenseEndpoint::UpdateDownload)->latest('id')->firstOrFail();

    expect($log->outcome)->toBe(CheckOutcome::Active)
        ->and($log->release_id)->toBe($release->getKey())
        ->and($log->license_id)->toBe($this->license->getKey())
        ->and($log->client_version)->toBe('1.0.0')
        ->and($log->key_hash)->toBe(hash('sha256', $this->license->key));
});

it('applies the update rate limit per license key', function () {
    config(['licensing.limits.update_per_hour' => 2]);
    $body = ['key' => $this->license->key, 'domain' => self::DOMAIN, 'version' => '1.0.0'];

    $this->callLicense('update/check', $body)->assertOk();
    $this->callLicense('update/download', $body)->assertOk();
    $this->callLicense('update/check', $body)->assertStatus(429)->assertHeader('Retry-After');
});
