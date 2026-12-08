<?php

use App\Services\Licensing\Http\ForceJsonApi;
use Illuminate\Testing\TestResponse;
use Tests\Contract\ContractTestCase;

uses(ContractTestCase::class);

/*
| Hata sözleşmesi: biçim, oran ve altyapı sorunları imzasız `{"error": {"code", "message"}}` gövdesiyle döner;
| iş sonuçları (geçersiz anahtar, süresi dolmuş lisans) hata DEĞİLDİR ve HTTP 200 ile imzalı cevap alır.
*/

/** Hata cevabının ortak sözleşmesi: tek anahtar, doğru kod, çevrilmiş ileti, imza yok, istek kimliği ve önbellek yok. */
function assertErrorEnvelope(TestResponse $response, int $status, string $code): void
{
    $json = $response->json();

    expect($response->getStatusCode())->toBe($status)
        ->and(array_keys($json))->toBe(['error'])
        ->and(array_keys($json['error']))->toBe(['code', 'message'])
        ->and($json['error']['code'])->toBe($code)
        ->and($json['error']['message'])->not->toBe('')->not->toStartWith('license.errors.')
        ->and($json)->not->toHaveKeys(['payload', 'signature'])
        ->and($response->headers->get('X-Request-Id'))->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
}

it('answers every client or format error with the unsigned error envelope', function (Closure $request, int $status, string $code) {
    assertErrorEnvelope($request($this), $status, $code);
})->with([
    'malformed json' => [fn ($t) => $t->call('POST', '/license/check', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{bad'), 400, 'malformed_json'],
    'payload too large' => [fn ($t) => $t->postJson('/license/check', ['key' => str_repeat('A', ForceJsonApi::MAX_BODY_BYTES), 'domain' => 'erp.example.test']), 413, 'payload_too_large'],
    'unsupported media type' => [fn ($t) => $t->post('/license/check', ['key' => 'A', 'domain' => 'erp.example.test'], ['Accept' => 'application/json', 'Content-Type' => 'application/x-www-form-urlencoded']), 415, 'unsupported_media_type'],
    'validation failed' => [fn ($t) => $t->postJson('/license/check', ['domain' => 'erp.example.test']), 422, 'validation_failed'],
    'method not allowed' => [fn ($t) => $t->json('GET', '/license/check'), 405, 'method_not_allowed'],
]);

it('rejects the update endpoints with a malformed version using the validation error', function (string $version) {
    assertErrorEnvelope($this->callLicense('update/check', ['key' => 'A', 'domain' => 'erp.example.test', 'version' => $version]), 422, 'validation_failed');
})->with(['1.2', 'v1.2.3', '1.2.3-beta', '', '1.2.3.4']);

it('answers a missing signing key with 503 and Retry-After, never with an unsigned success', function () {
    unlink($this->privateKeyPath());

    $response = $this->callLicense('check', $this->bodyFor('check'));

    assertErrorEnvelope($response, 503, 'signing_unavailable');
    expect($response->headers->get('Retry-After'))->toBe('60');
});

it('answers rate limited calls with 429 and a positive Retry-After', function () {
    config(['licensing.limits.check_per_hour' => 1]);

    $this->callLicense('check', $this->bodyFor('check'))->assertOk();
    $response = $this->callLicense('check', $this->bodyFor('check'));

    assertErrorEnvelope($response, 429, 'rate_limited');
    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0);
});

it('answers a forged package link with 403 invalid_download_link', function () {
    $this->publishRelease('1.1.0');
    $url = $this->verified($this->envelope('update/download'), 'update/download')['url'];

    assertErrorEnvelope($this->get(preg_replace('/&signature=[^&]+/', '&signature=forged', $url)), 403, 'invalid_download_link');
});

it('does not turn business outcomes into errors', function (string $action) {
    $unknown = ['key' => 'ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ-ZZZZZ', 'domain' => 'erp.example.test'] + array_diff_key($this->bodyFor($action), ['key' => 1, 'domain' => 1]);
    $response = $this->callLicense($action, $unknown)->assertOk();

    expect($response->json())->toHaveKeys(['payload', 'signature'])->not->toHaveKey('error')
        ->and(json_decode($response->json('payload'), true)['status'])->toBe('invalid');
})->with(['activate', 'check', 'module/request', 'update/check', 'update/download']);

it('never reveals key details, paths or exception text in any error body', function () {
    $response = $this->callLicense('check', ['key' => str_repeat('K', 600), 'domain' => 'erp.example.test']);

    expect($response->getContent())->not->toContain(str_repeat('K', 20))->not->toContain(base_path())->not->toContain('Exception');
});
