<?php

use App\Models\LicenseActivation;
use App\Models\LicenseSigningKey;
use App\Services\Licensing\ConfigLicenseOptions;
use App\Services\Licensing\Http\ForceJsonApi;
use App\Services\Licensing\LicenseOptions;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(fn () => $this->bootLicenseServer());
afterEach(fn () => $this->shutdownLicenseServer());

function licenseUrl(string $path): string
{
    return '/'.config('licensing.route_prefix').'/'.$path;
}

it('answers invalid request fields with an unsigned 422 and no hint about the key format', function (array $body) {
    $response = test()->callLicense('activate', $body);

    $response->assertStatus(422)->assertExactJson([
        'error' => ['code' => 'validation_failed', 'message' => __('license.errors.validation_failed')],
    ]);
    expect($response->headers->get('X-Request-Id'))->toHaveLength(26);
})->with([
    'missing key' => [['domain' => 'erp.example.test']],
    'empty key' => [['key' => '', 'domain' => 'erp.example.test']],
    'key too long' => [['key' => str_repeat('A', 513), 'domain' => 'erp.example.test']],
    'key not a string' => [['key' => ['x'], 'domain' => 'erp.example.test']],
    'missing domain' => [['key' => 'AAAAA']],
    'domain with scheme' => [['key' => 'AAAAA', 'domain' => 'https://erp.example.test']],
    'domain with port' => [['key' => 'AAAAA', 'domain' => 'erp.example.test:8080']],
    'domain with path' => [['key' => 'AAAAA', 'domain' => 'erp.example.test/app']],
    'domain with underscore' => [['key' => 'AAAAA', 'domain' => 'erp_test.example.test']],
    'localhost' => [['key' => 'AAAAA', 'domain' => 'localhost']],
    'localhost subdomain' => [['key' => 'AAAAA', 'domain' => 'app.localhost']],
    'ip address' => [['key' => 'AAAAA', 'domain' => '10.0.0.1']],
    'shortened loopback' => [['key' => 'AAAAA', 'domain' => '127.1']],
    'hex loopback' => [['key' => 'AAAAA', 'domain' => '0x7f.1']],
    'single label' => [['key' => 'AAAAA', 'domain' => 'intranet']],
    'local suffix' => [['key' => 'AAAAA', 'domain' => 'printer.local']],
    'domain with trailing newline' => [['key' => 'AAAAA', 'domain' => "erp.example.test\n"]],
    'domain too long' => [['key' => 'AAAAA', 'domain' => str_repeat('a', 191)]],
    'bad nonce' => [['key' => 'AAAAA', 'domain' => 'erp.example.test', 'nonce' => 'no spaces allowed']],
]);

it('validates the module field of the module request endpoint', function (array $extra) {
    test()->callLicense('module/request', ['key' => 'AAAAA', 'domain' => 'erp.example.test', ...$extra])->assertStatus(422);
})->with([
    'missing' => [[]],
    'uppercase' => [['module' => 'HR']],
    'leading digit' => [['module' => '1hr']],
    'path-like' => [['module' => '../etc']],
]);

it('rejects non JSON content with 415', function () {
    $this->post(licenseUrl('activate'), ['key' => 'A', 'domain' => 'erp.example.test'], ['Accept' => 'application/json', 'Content-Type' => 'application/x-www-form-urlencoded'])
        ->assertStatus(415)->assertJsonPath('error.code', 'unsupported_media_type');
});

it('rejects malformed JSON with 400', function (string $body) {
    $this->call('POST', licenseUrl('activate'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], $body)
        ->assertStatus(400)->assertJsonPath('error.code', 'malformed_json');
})->with(['{bad json', '', '"just a string"', '["a","b"]']);

it('rejects bodies larger than four kilobytes with 413', function () {
    $this->callLicense('activate', ['key' => str_repeat('A', ForceJsonApi::MAX_BODY_BYTES), 'domain' => 'erp.example.test'])
        ->assertStatus(413)->assertJsonPath('error.code', 'payload_too_large');
});

it('rejects other HTTP methods with 405 and an Allow header', function (string $method) {
    $this->json($method, licenseUrl('check'))
        ->assertStatus(405)->assertHeader('Allow', 'POST')->assertJsonPath('error.code', 'method_not_allowed');
})->with(['GET', 'PUT', 'DELETE']);

it('answers unknown endpoints under the license prefix with the contract 404 for every method', function (string $method) {
    $this->json($method, licenseUrl('nope'))
        ->assertStatus(404)->assertJsonPath('error.code', 'not_found');
})->with(['GET', 'POST', 'PUT', 'DELETE']);

it('fails closed with 503 and never a signed success when no signing key is usable', function (string $scenario) {
    $license = $this->makeLicense();

    if ($scenario === 'no key row') {
        LicenseSigningKey::query()->delete();
    } else {
        unlink($this->keysDirectory.'/'.$this->signingKey->kid.'.pem');
    }

    $response = $this->callLicense('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);

    $response->assertStatus(503)->assertHeader('Retry-After', '60')->assertJsonPath('error.code', 'signing_unavailable');
    expect($response->json())->not->toHaveKey('payload')
        ->and(LicenseActivation::query()->count())->toBe(0);
})->with(['no key row', 'missing file']);

it('rolls the activation back when the answer cannot be signed', function () {
    $license = $this->makeLicense();
    unlink($this->keysDirectory.'/'.$this->signingKey->kid.'.pem');

    $this->callLicense('activate', ['key' => $license->key, 'domain' => 'erp.example.test'])->assertStatus(503);

    expect(LicenseActivation::query()->count())->toBe(0);
});

it('hides exception details on unexpected failures', function () {
    $license = $this->makeLicense();
    // Tolerans süresi okunurken beklenmeyen bir hata oluşur.
    $this->app->instance(LicenseOptions::class, new class extends ConfigLicenseOptions
    {
        public function defaultGraceDays(): int
        {
            throw new RuntimeException('secret path /var/www/db password');
        }
    });

    $response = $this->callLicense('activate', ['key' => $license->key, 'domain' => 'erp.example.test']);

    $response->assertStatus(500)->assertJsonPath('error.code', 'server_error');
    expect($response->getContent())->not->toContain('secret')->not->toContain('/var/www');
});

it('puts a request id on every error answer', function () {
    $response = $this->callLicense('check', ['domain' => 'erp.example.test']);

    expect($response->headers->get('X-Request-Id'))->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});
