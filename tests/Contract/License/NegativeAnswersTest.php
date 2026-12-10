<?php

use Tests\Contract\ContractTestCase;
use Tests\Contract\Support\ContractVerifier;
use Tests\Contract\Support\ContractViolation;

uses(ContractTestCase::class);

/*
| Olumsuz cevap kalıpları: doğru imzalı olsa bile istemcinin REDDETMESİ gereken cevaplar. Bu testler doğrulayıcının (ve dolayısıyla
| sözleşmenin) her kuralının gerçekten kırıldığını gösterir; sunucu bu kalıpları hiçbir koşulda üretmemelidir.
*/

/** Geçerli bir `update/download` yükü; testler bir alanını bozar. */
function validRelease(array $override = []): array
{
    return [
        'version' => '1.1.0',
        'sha256' => str_repeat('a', 64),
        'size' => 1024,
        'url' => 'https://license.example.test/license/update/package/x/y?signature=z',
        ...$override,
    ];
}

it('accepts the well-formed baseline payloads', function () {
    expect($this->rejectionOf(['entitlements' => ['hr'], 'expires_at' => null, 'grace_ends_at' => null], 'check'))->toBe('accepted')
        ->and($this->rejectionOf(validRelease(), 'update/download'))->toBe('accepted')
        ->and($this->rejectionOf(['url' => 'https://store.example.test/buy'], 'module/request'))->toBe('accepted');
});

it('rejects status values the server must never produce', function (string $status) {
    expect($this->rejectionOf(['status' => $status, 'entitlements' => [], 'expires_at' => null, 'grace_ends_at' => null], 'check'))->toBe('status');
})->with(['pending', 'ACTIVE', 'revoked', '', 'unknown']);

it('rejects malformed license status payloads', function (array $payload, string $expected) {
    $base = ['entitlements' => [], 'expires_at' => null, 'grace_ends_at' => null];

    expect($this->rejectionOf([...$base, ...$payload], 'check'))->toBe($expected);
})->with([
    'entitlements is a string' => [['entitlements' => 'hr'], 'entitlements'],
    'entitlements holds a non-string' => [['entitlements' => ['hr', 5]], 'entitlements'],
    'entitlements is an object' => [['entitlements' => ['a' => 'hr']], 'entitlements'],
    'entitlements contains core' => [['entitlements' => ['core', 'hr']], 'entitlements_content'],
    'entitlements has duplicates' => [['entitlements' => ['hr', 'hr']], 'entitlements_content'],
    'inactive license with entitlements' => [['status' => 'suspended', 'entitlements' => ['hr']], 'inactive_payload_not_empty'],
    'inactive license with expiry' => [['status' => 'expired', 'expires_at' => '2030-01-01T00:00:00+00:00'], 'inactive_payload_not_empty'],
    'expires_at is not a date' => [['expires_at' => 'tomorrow-ish-never'], 'expires_at'],
    'grace_ends_at is a number' => [['grace_ends_at' => 5], 'grace_ends_at'],
]);

it('rejects a module request answer with an unsafe or inactive purchase url', function (array $payload) {
    expect($this->rejectionOf($payload, 'module/request'))->toBe('url');
})->with([
    'http' => [['url' => 'http://store.example.test/buy']],
    'javascript' => [['url' => 'javascript:alert(1)']],
    'not a url' => [['url' => 'https://']],
    'inactive license with url' => [['status' => 'suspended', 'url' => 'https://store.example.test/buy']],
    'number' => [['url' => 5]],
]);

it('rejects malformed release answers', function (array $override, string $expected) {
    expect($this->rejectionOf(validRelease($override), 'update/download'))->toBe($expected);
})->with([
    'version with prerelease' => [['version' => '1.2.3-beta'], 'version'],
    'version with two parts' => [['version' => '1.2'], 'version'],
    'version equal to installed' => [['version' => '1.0.0'], 'version'],
    'version older than installed' => [['version' => '0.9.0'], 'version'],
    'version with trailing newline' => [['version' => "1.1.0\n"], 'version'],
    'sha256 uppercase' => [['sha256' => str_repeat('A', 64)], 'sha256'],
    'sha256 63 characters' => [['sha256' => str_repeat('a', 63)], 'sha256'],
    'sha256 with trailing newline' => [['sha256' => str_repeat('a', 64)."\n"], 'sha256'],
    'size above two gigabytes' => [['size' => 2_147_483_649], 'size'],
    'size as text' => [['size' => '1024'], 'size'],
    'url on another host' => [['url' => 'https://evil.example.test/p.zip'], 'url'],
    'url on another port' => [['url' => 'https://license.example.test:8443/p.zip'], 'url'],
    'url with user info' => [['url' => 'https://user:pass@license.example.test/p.zip'], 'url'],
    'url with backslash' => [['url' => 'https://license.example.test/\\p.zip'], 'url'],
    'url over plain http' => [['url' => 'http://license.example.test/p.zip'], 'url'],
    'missing url' => [['url' => null], 'url'],
]);

it('rejects release fields without a version, and a release offered to an inactive license', function () {
    expect($this->rejectionOf(['sha256' => str_repeat('a', 64)], 'update/check'))->toBe('release_fields_without_version')
        ->and($this->rejectionOf([...validRelease(), 'status' => 'suspended'], 'update/check'))->toBe('release_for_inactive_license');
});

it('accepts the insecure local package address only when explicitly allowed', function () {
    $local = validRelease(['url' => 'http://license.example.test/p.zip']);

    expect($this->rejectionOf($local, 'update/download'))->toBe('url');

    // Yerel testte kaynak da `http` olduğunda (aynı kaynak) kabul edilir.
    $envelope = $this->signedEnvelope($local, 'update/download');

    expect(fn () => ContractVerifier::verify($envelope, $this->publicKeyPem(), $this->license->key, 'Erp.EXAMPLE.test', 'update/download', serverUrl: 'http://license.example.test', allowInsecureLocal: true))->not->toThrow(ContractViolation::class);

    // Aynı kaynaklı ama düz `http` adres, yerel izin verilmediğinde HTTPS kuralından reddedilir (aynı-kaynak kuralından değil).
    expect(fn () => ContractVerifier::verify($envelope, $this->publicKeyPem(), $this->license->key, 'Erp.EXAMPLE.test', 'update/download', serverUrl: 'http://license.example.test', allowInsecureLocal: false))->toThrow(ContractViolation::class, 'url_not_https');
});

it('rejects an answer that omits or mistypes the envelope fields', function (array $drop, string $expected) {
    $payload = ['entitlements' => [], 'expires_at' => null, 'grace_ends_at' => null];
    $envelope = $this->signedEnvelope($payload, 'check');
    $decoded = json_decode($envelope['payload'], true);

    foreach ($drop as $field => $value) {
        $value === '__drop__' ? $decoded = array_diff_key($decoded, [$field => 1]) : $decoded[$field] = $value;
    }

    $text = (string) json_encode($decoded);
    openssl_sign($text, $signature, openssl_pkey_get_private((string) file_get_contents($this->privateKeyPath())), OPENSSL_ALGO_SHA256);

    expect($this->violationOf(['payload' => $text, 'signature' => base64_encode($signature)], 'check'))->toBe($expected);
})->with([
    'no key_hash' => [['key_hash' => '__drop__'], 'key_hash'],
    'no domain' => [['domain' => '__drop__'], 'domain'],
    'no server_time' => [['server_time' => '__drop__'], 'server_time'],
    'server_time not parseable' => [['server_time' => 'not a date'], 'server_time'],
    'server_time as number' => [['server_time' => 12345], 'server_time'],
]);
