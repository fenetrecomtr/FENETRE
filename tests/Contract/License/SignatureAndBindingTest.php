<?php

use Illuminate\Support\Carbon;
use Tests\Contract\ContractTestCase;
use Tests\Contract\Support\ClientRules;
use Tests\Contract\Support\OpenSslCli;

uses(ContractTestCase::class);

/** Senaryonun bağlı alan adı (`UpdateScenario::DOMAIN` ile aynı; büyük/küçük harf karışık, yankı testi için). */
const SIGNATURE_DOMAIN = 'Erp.EXAMPLE.test';

/*
| İmza ve bağ kuralları: iki bağımsız doğrulama yolu (PHP + OpenSSL CLI) aynı cevabı verir; payload, anahtar, alan adı,
| eylem veya saat penceresi dışına çıkan her cevap istemci tarafından reddedilir.
*/

it('has the OpenSSL command line available as the second signature oracle', function () {
    expect(OpenSslCli::available())->toBeTrue();
});

it('verifies identically through PHP openssl and the OpenSSL command line', function (string $action) {
    $envelope = $this->envelope($action);
    $raw = base64_decode($envelope['signature'], true);

    expect(openssl_verify($envelope['payload'], $raw, $this->publicKeyPem(), OPENSSL_ALGO_SHA256))->toBe(1)
        ->and(OpenSslCli::verify($envelope['payload'], $raw, $this->publicKeyPem()))->toBeTrue();
})->with(array_keys(ClientRules::ACTIONS));

it('rejects a payload changed by a single byte at any sampled position through both oracles', function () {
    $envelope = $this->envelope('activate');
    $length = strlen($envelope['payload']);

    foreach (range(0, $length - 1, max(1, intdiv($length, 12))) as $position) {
        $tampered = $envelope;
        $tampered['payload'][$position] = $tampered['payload'][$position] === 'x' ? 'y' : 'x';
        $raw = base64_decode($envelope['signature'], true);

        expect(openssl_verify($tampered['payload'], $raw, $this->publicKeyPem(), OPENSSL_ALGO_SHA256))->not->toBe(1)
            ->and(OpenSslCli::verify($tampered['payload'], $raw, $this->publicKeyPem()))->toBeFalse()
            ->and($this->violationOf($tampered, 'activate'))->toBe('signature');
    }
});

it('rejects a damaged, truncated or re-encoded signature', function (Closure $damage, string $expected) {
    $envelope = $this->envelope('check');
    $envelope['signature'] = $damage($envelope['signature']);

    expect($this->violationOf($envelope, 'check'))->toBe($expected);
})->with([
    'flipped first character' => [fn (string $s) => ($s[0] === 'A' ? 'B' : 'A').substr($s, 1), 'signature'],
    'truncated' => [fn (string $s) => substr($s, 0, 40), 'signature'],
    'not base64' => [fn (string $s) => '***'.$s, 'signature_encoding'],
]);

it('rejects envelopes with a missing or non-string payload or signature and a payload that is not json', function () {
    $envelope = $this->envelope('check');

    expect($this->violationOf(['signature' => $envelope['signature']], 'check'))->toBe('envelope')
        ->and($this->violationOf(['payload' => $envelope['payload']], 'check'))->toBe('envelope')
        ->and($this->violationOf(['payload' => json_decode($envelope['payload'], true), 'signature' => $envelope['signature']], 'check'))->toBe('envelope');

    // JSON olmayan ama doğru imzalı yük: yükü aynı anahtarla imzalamak için özel anahtar dosyasından okunur.
    $private = openssl_pkey_get_private(file_get_contents($this->privateKeyPath()));
    openssl_sign('not json', $signature, $private, OPENSSL_ALGO_SHA256);

    expect($this->violationOf(['payload' => 'not json', 'signature' => base64_encode($signature)], 'check'))->toBe('payload_json');
});

it('rejects an answer signed by another key', function () {
    $other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    $otherPublic = openssl_pkey_get_details($other)['key'];

    expect($this->violationOf($this->envelope('check'), 'check', pem: $otherPublic))->toBe('signature');
});

it('binds the answer to the key, the domain (case-insensitive) and the action', function () {
    $envelope = $this->envelope('module/request');

    expect($this->violationOf($envelope, 'module/request'))->toBeNull()
        ->and($this->violationOf($envelope, 'module/request', key: 'another-key'))->toBe('key_hash')
        ->and($this->violationOf($envelope, 'module/request', domain: 'other.example.test'))->toBe('domain')
        ->and($this->violationOf($envelope, 'module/request', domain: strtoupper(SIGNATURE_DOMAIN)))->toBeNull()
        ->and($this->violationOf($envelope, 'update/check'))->toBe('action');
});

it('echoes the domain exactly as the client wrote it', function () {
    $payload = $this->verified($this->envelope('check'), 'check');

    expect($payload['domain'])->toBe(SIGNATURE_DOMAIN)->not->toBe(strtolower(SIGNATURE_DOMAIN));
});

it('hashes the key as lowercase hex sha256 of the raw key without normalization', function () {
    $payload = $this->verified($this->envelope('check'), 'check');

    expect($payload['key_hash'])->toBe(hash('sha256', $this->license->key))->toMatch('/^[a-f0-9]{64}$/')
        ->and($payload['key_hash'])->not->toBe(hash('sha256', strtolower($this->license->key)));
});

it('accepts server time inside the window and rejects it outside, in both directions', function (string $action, int $window) {
    $envelope = $this->envelope($action);
    $serverTime = strtotime(json_decode($envelope['payload'], true)['server_time']);

    $at = fn (int $offset) => Carbon::createFromTimestamp($serverTime + $offset);

    expect($window)->toBe(ClientRules::skewFor($action))
        ->and($this->violationOf($envelope, $action, now: $at($window)))->toBeNull()
        ->and($this->violationOf($envelope, $action, now: $at(-$window)))->toBeNull()
        ->and($this->violationOf($envelope, $action, now: $at($window + 1)))->toBe('server_time')
        ->and($this->violationOf($envelope, $action, now: $at(-$window - 1)))->toBe('server_time');
})->with([
    'activate' => ['activate', 86_400],
    'check' => ['check', 86_400],
    'module/request' => ['module/request', 86_400],
    'update/check' => ['update/check', 86_400],
    'update/download' => ['update/download', 300],
]);

it('writes server time in UTC ISO-8601 from the server clock on every call', function () {
    $this->travelTo(now()->setMicros(0));
    $first = $this->verified($this->envelope('check'), 'check')['server_time'];
    $this->travel(90)->seconds();
    $second = $this->verified($this->envelope('check'), 'check')['server_time'];

    expect($first)->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(\+00:00|Z)$/')
        ->and(strtotime($second) - strtotime($first))->toBe(90);
});
