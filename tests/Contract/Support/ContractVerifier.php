<?php

namespace Tests\Contract\Support;

use Carbon\CarbonInterface;

/**
 * ERP istemcisinin cevap doğrulamasının bağımsız yeniden uygulaması (sunucu sınıflarını KULLANMAZ).
 *
 * Sırayla: zarf biçimi, iki bağımsız imza doğrulaması (PHP ve OpenSSL CLI; ayrışırsa ihlal), anahtar/alan adı/eylem bağı,
 * saat penceresi ve eyleme özgü yük şeması. İhlal `ContractViolation` ile bildirilir; ek (bilinmeyen) alanlar yok sayılır.
 */
final class ContractVerifier
{
    /**
     * @param  array<string, mixed>  $envelope  Ham cevap gövdesi.
     * @param  string  $action  İstenen uç (`activate`, `update/check` ...).
     * @param  bool  $allowInsecureLocal  Yerel test için `http://` paket adresini kabul eder (üretimde kapalı).
     * @return array<string, mixed> Doğrulanmış yük.
     */
    public static function verify(
        array $envelope,
        string $publicPem,
        string $key,
        string $domain,
        string $action,
        ?CarbonInterface $now = null,
        string $serverUrl = '',
        string $installedVersion = '1.0.0',
        bool $allowInsecureLocal = false,
    ): array {
        $payload = self::verifySignatureAndBinding($envelope, $publicPem, $key, $domain, $action, $now ?? now());

        self::assertSchema($payload, $action, $serverUrl, $installedVersion, $allowInsecureLocal);

        return $payload;
    }

    /**
     * İmza ve bağ denetimi (şema hariç).
     *
     * @param  array<string, mixed>  $envelope
     * @return array<string, mixed>
     */
    public static function verifySignatureAndBinding(array $envelope, string $publicPem, string $key, string $domain, string $action, CarbonInterface $now): array
    {
        if (! is_string($envelope['payload'] ?? null) || ! is_string($envelope['signature'] ?? null)) {
            throw new ContractViolation('envelope');
        }

        $raw = base64_decode($envelope['signature'], true);

        if ($raw === false) {
            throw new ContractViolation('signature_encoding');
        }

        $php = openssl_verify($envelope['payload'], $raw, $publicPem, OPENSSL_ALGO_SHA256) === 1;
        $cli = OpenSslCli::verify($envelope['payload'], $raw, $publicPem);

        if ($php !== $cli) {
            throw new ContractViolation('oracle_disagreement');
        }

        if (! $php) {
            throw new ContractViolation('signature');
        }

        $payload = json_decode($envelope['payload'], true);

        if (! is_array($payload)) {
            throw new ContractViolation('payload_json');
        }

        if (! hash_equals(hash('sha256', $key), (string) ($payload['key_hash'] ?? ''))) {
            throw new ContractViolation('key_hash');
        }

        if (strcasecmp((string) ($payload['domain'] ?? ''), $domain) !== 0) {
            throw new ContractViolation('domain');
        }

        if (ClientRules::bindsAction($action) && ($payload['action'] ?? null) !== $action) {
            throw new ContractViolation('action');
        }

        $time = is_string($payload['server_time'] ?? null) ? strtotime($payload['server_time']) : false;

        if ($time === false || abs($time - $now->getTimestamp()) > ClientRules::skewFor($action)) {
            throw new ContractViolation('server_time');
        }

        return $payload;
    }

    /**
     * Eyleme özgü yük şeması: istemcinin okuduğu alanların tipi ve biçimi.
     *
     * @param  array<string, mixed>  $payload
     */
    private static function assertSchema(array $payload, string $action, string $serverUrl, string $installedVersion, bool $allowInsecureLocal): void
    {
        if (! in_array($payload['status'] ?? null, ClientRules::STATUSES, true)) {
            throw new ContractViolation('status');
        }

        match ($action) {
            'activate', 'check' => self::assertLicenseStatus($payload),
            'module/request' => self::assertModuleRequest($payload),
            default => self::assertRelease($payload, $action, $serverUrl, $installedVersion, $allowInsecureLocal),
        };
    }

    /** @param  array<string, mixed>  $payload */
    private static function assertLicenseStatus(array $payload): void
    {
        $entitlements = $payload['entitlements'] ?? null;

        if (! is_array($entitlements) || ! array_is_list($entitlements) || array_filter($entitlements, fn (mixed $item): bool => ! is_string($item)) !== []) {
            throw new ContractViolation('entitlements');
        }

        if ($payload['status'] !== 'active' && ($entitlements !== [] || ($payload['expires_at'] ?? null) !== null || ($payload['grace_ends_at'] ?? null) !== null)) {
            throw new ContractViolation('inactive_payload_not_empty');
        }

        if (in_array('core', $entitlements, true) || array_unique($entitlements) !== $entitlements) {
            throw new ContractViolation('entitlements_content');
        }

        foreach (['expires_at', 'grace_ends_at'] as $field) {
            if (! array_key_exists($field, $payload) || ($payload[$field] !== null && (! is_string($payload[$field]) || strtotime($payload[$field]) === false))) {
                throw new ContractViolation($field);
            }
        }
    }

    /** @param  array<string, mixed>  $payload */
    private static function assertModuleRequest(array $payload): void
    {
        if (array_key_exists('url', $payload) && ($payload['status'] !== 'active' || ! is_string($payload['url']) || ! str_starts_with($payload['url'], 'https://') || filter_var($payload['url'], FILTER_VALIDATE_URL) === false)) {
            throw new ContractViolation('url');
        }
    }

    /** @param  array<string, mixed>  $payload */
    private static function assertRelease(array $payload, string $action, string $serverUrl, string $installedVersion, bool $allowInsecureLocal): void
    {
        if (! array_key_exists('version', $payload)) {
            // Sürüm yoksa yalnız durum taşınır; indirme/özet alanları da bulunmamalıdır.
            if (array_intersect(['sha256', 'size', 'url'], array_keys($payload)) !== []) {
                throw new ContractViolation('release_fields_without_version');
            }

            return;
        }

        if ($payload['status'] !== 'active') {
            throw new ContractViolation('release_for_inactive_license');
        }

        if (! is_string($payload['version']) || preg_match(ClientRules::VERSION_PATTERN, $payload['version']) !== 1 || ! version_compare($payload['version'], $installedVersion, '>')) {
            throw new ContractViolation('version');
        }

        if (! is_string($payload['sha256'] ?? null) || preg_match(ClientRules::SHA256_PATTERN, $payload['sha256']) !== 1) {
            throw new ContractViolation('sha256');
        }

        if (! is_int($payload['size'] ?? null) || $payload['size'] < 0 || $payload['size'] > ClientRules::MAX_PACKAGE_BYTES) {
            throw new ContractViolation('size');
        }

        if ($action === 'update/download') {
            self::assertPackageUrl((string) ($payload['url'] ?? ''), $serverUrl, $allowInsecureLocal);
        }
    }

    private static function assertPackageUrl(string $url, string $serverUrl, bool $allowInsecureLocal): void
    {
        $target = (array) parse_url($url);
        $base = (array) parse_url($serverUrl);
        $port = fn (array $parts): int => (int) ($parts['port'] ?? (($parts['scheme'] ?? 'https') === 'https' ? 443 : 80));

        $sameOrigin = strtolower((string) ($base['scheme'] ?? '')) === strtolower((string) ($target['scheme'] ?? '.'))
            && strtolower((string) ($base['host'] ?? '')) === strtolower((string) ($target['host'] ?? '.'))
            && $port($base) === $port($target);

        if (! $sameOrigin || isset($target['user']) || isset($target['pass']) || str_contains($url, '\\')) {
            throw new ContractViolation('url');
        }

        if (! str_starts_with($url, 'https://') && ! $allowInsecureLocal) {
            throw new ContractViolation('url_not_https');
        }
    }
}
