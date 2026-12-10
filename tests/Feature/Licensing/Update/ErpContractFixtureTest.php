<?php

use Tests\Feature\Licensing\Update\UpdateScenario;

uses(UpdateScenario::class);

beforeEach(fn () => $this->bootScenario());
afterEach(fn () => $this->shutdownScenario());

/** Fikstür: ERP istemcisinin update/* cevapları için uyguladığı kurallar (yalnız okunarak elle yazıldı). */
function erpContract(): array
{
    return json_decode(file_get_contents(__DIR__.'/Fixtures/erp-update-contract.json'), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * ERP istemcisinin kabul koşullarını fikstürdeki kurallarla uygular. Kural ihlalinde ihlalin adını döndürür.
 *
 * @param  array<string, mixed>  $payload
 */
function erpRejects(array $payload, string $action, string $installedVersion, string $serverUrl): ?string
{
    $contract = erpContract();
    $rules = $contract['rules'];
    $spec = $contract['actions'][$action];

    foreach ($spec['required'] as $field) {
        if (! array_key_exists($field, $payload)) {
            return 'missing:'.$field;
        }
    }

    if ($payload['action'] !== $action || ! in_array($payload['status'], $rules['status_values'], true) || preg_match('/'.$rules['key_hash_pattern'].'/', $payload['key_hash']) !== 1) {
        return 'envelope';
    }

    if (! isset($payload['version'])) {
        return null;
    }

    foreach ($spec['when_available'] as $field) {
        if (! array_key_exists($field, $payload)) {
            return 'missing:'.$field;
        }
    }

    if (preg_match('/'.$rules['version_pattern'].'/', $payload['version']) !== 1 || ! version_compare($payload['version'], $installedVersion, '>')) {
        return 'version';
    }

    if (preg_match('/'.$rules['sha256_pattern'].'/', $payload['sha256']) !== 1 || ! is_int($payload['size']) || $payload['size'] > $rules['max_package_bytes']) {
        return 'digest';
    }

    if ($action === 'update/download') {
        $target = parse_url($payload['url']);
        $base = parse_url($serverUrl);
        $port = fn (array $url): int => (int) ($url['port'] ?? (($url['scheme'] ?? 'https') === 'https' ? 443 : 80));

        $sameOrigin = strtolower((string) $base['scheme']) === strtolower((string) ($target['scheme'] ?? '.'))
            && strtolower((string) $base['host']) === strtolower((string) ($target['host'] ?? '.'))
            && $port($base) === $port($target);

        // Fikstürdeki her URL kuralı uygulanır: aynı köken, userinfo yasağı, yasaklı karakterler ve üretimde https zorunluluğu.
        $forbidden = array_filter($rules['url_must_not_contain'], fn (string $pattern): bool => preg_match('/'.$pattern.'/', $payload['url']) === 1);
        $insecure = $rules['url_requires_https_in_production'] && app()->isProduction() && strtolower((string) ($target['scheme'] ?? '')) !== 'https';
        $hasUserInfo = $rules['url_must_not_have_userinfo'] && (isset($target['user']) || isset($target['pass']));

        if (! $sameOrigin || $hasUserInfo || $forbidden !== [] || $insecure) {
            return 'url';
        }
    }

    return null;
}

it('produces update/check payloads the ERP client accepts', function () {
    $this->publishRelease('1.1.0');

    $payload = $this->updateAnswer('update/check', '1.0.0');

    expect(erpRejects($payload, 'update/check', '1.0.0', config('app.url')))->toBeNull()
        ->and($payload['status'])->not->toBe(erpContract()['rules']['forbidden_status_values'][0]);
});

it('produces update/download payloads the ERP client accepts, within its clock window', function () {
    $this->publishRelease('1.1.0');

    $payload = $this->updateAnswer('update/download', '1.0.0', window: erpContract()['actions']['update/download']['max_clock_skew_seconds']);

    expect(erpRejects($payload, 'update/download', '1.0.0', config('app.url')))->toBeNull();
});

it('produces payloads without a version that the ERP client treats as "no package"', function () {
    $this->publishRelease('1.1.0');

    foreach (['update/check', 'update/download'] as $action) {
        $payload = $this->updateAnswer($action, '1.1.0');

        expect(erpRejects($payload, $action, '1.1.0', config('app.url')))->toBeNull()->and($payload)->not->toHaveKey('version');
    }
});

it('would be rejected by the ERP rules when the url is foreign, carries user info or a backslash', function (string $url) {
    $this->publishRelease('1.1.0');
    $payload = $this->updateAnswer('update/download', '1.0.0');
    $payload['url'] = $url;

    expect(erpRejects($payload, 'update/download', '1.0.0', config('app.url')))->toBe('url');
})->with([
    'foreign host' => 'https://attacker.invalid/package.zip',
    'user info' => 'http://user:pass@localhost/package.zip',
    'backslash' => 'http://localhost\\package.zip',
]);

it('would be rejected by the ERP rules when the offered version is not newer', function () {
    $this->publishRelease('1.1.0');
    $payload = $this->updateAnswer('update/check', '1.0.0');

    expect(erpRejects($payload, 'update/check', '1.1.0', config('app.url')))->toBe('version');
});

it('never sends the client-only pending status', function () {
    foreach (['update/check', 'update/download'] as $action) {
        expect($this->updateAnswer($action)['status'])->not->toBe('pending');
    }
});
