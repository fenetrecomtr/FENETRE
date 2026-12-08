<?php

namespace Tests\Feature\Licensing\Support;

use Carbon\CarbonInterface;
use RuntimeException;

/**
 * ERP istemci sözleşmesinin cevap doğrulamasını (RSA PKCS#1 v1.5 + SHA-256 imzası, `key_hash`, `domain`,
 * `server_time`, `action` bağı) bu projede BAĞIMSIZ yeniden uygular. Yalnızca genel anahtarı kullanır.
 * Sözleşme dışı davranış (ör. eksik alan) `RuntimeException` ile reddedilir; testler hem kabulü hem reddi sınar.
 */
final class ContractVerifier
{
    /** Normal uçlar için kabul edilen saat farkı (saniye); paket indirmede 300. */
    public const DEFAULT_WINDOW = 86_400;

    /**
     * @param  array<string, mixed>  $envelope  Ham cevap gövdesi.
     * @return array<string, mixed> Doğrulanmış yük.
     */
    public static function verify(
        array $envelope,
        string $publicPem,
        string $key,
        string $domain,
        ?string $action = null,
        ?CarbonInterface $clientNow = null,
        int $window = self::DEFAULT_WINDOW,
    ): array {
        $payloadText = $envelope['payload'] ?? null;
        $signature = base64_decode((string) ($envelope['signature'] ?? ''), true);

        if (! is_string($payloadText) || $signature === false) {
            throw new RuntimeException('envelope');
        }

        if (openssl_verify($payloadText, $signature, $publicPem, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('signature');
        }

        $payload = json_decode($payloadText, true);

        if (! is_array($payload)) {
            throw new RuntimeException('payload');
        }

        if (! hash_equals(hash('sha256', $key), (string) ($payload['key_hash'] ?? ''))) {
            throw new RuntimeException('key_hash');
        }

        if (strcasecmp((string) ($payload['domain'] ?? ''), $domain) !== 0) {
            throw new RuntimeException('domain');
        }

        if ($action !== null && str_contains($action, '/') && ($payload['action'] ?? null) !== $action) {
            throw new RuntimeException('action');
        }

        $serverTime = strtotime((string) ($payload['server_time'] ?? ''));

        if ($serverTime === false || abs($serverTime - ($clientNow ?? now())->getTimestamp()) > $window) {
            throw new RuntimeException('server_time');
        }

        return $payload;
    }
}
