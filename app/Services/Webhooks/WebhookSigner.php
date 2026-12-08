<?php

namespace App\Services\Webhooks;

use App\Models\Api\WebhookEndpoint;

/**
 * Webhook imzası (Stripe tarzı, zaman damgalı HMAC-SHA256).
 *
 * Başlık: `X-Webhook-Signature: t=<unix>,v1=<hex>` ve anahtar döndürme süresince `,v1=<hex2>` (eski anahtar).
 * İmzalanan metin: `<t>.<ham gövde>`. Alıcı: zaman damgasını tolerans içinde doğrular, kendi anahtarıyla imzayı yeniden
 * hesaplar ve başlıktaki HERHANGİ bir `v1` değeriyle sabit zamanlı karşılaştırır (`verify`).
 */
class WebhookSigner
{
    /** Alıcının kabul etmesi önerilen zaman sapması (saniye): tekrar saldırısı penceresi. */
    public const DEFAULT_TOLERANCE_SECONDS = 300;

    /** Başlık adı. */
    public const HEADER = 'X-Webhook-Signature';

    /** Tek bir anahtar için ham gövde imzası (hex). */
    public function signature(string $secret, int $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    /**
     * İmza başlığı değeri; verilen her anahtar için bir `v1` bölümü içerir.
     *
     * @param  list<string>  $secrets  Geçerli anahtarlar (yeni anahtar önce; döndürme sırasında eski anahtar da).
     */
    public function header(array $secrets, int $timestamp, string $body): string
    {
        $parts = ['t='.$timestamp];

        foreach ($secrets as $secret) {
            $parts[] = 'v1='.$this->signature($secret, $timestamp, $body);
        }

        return implode(',', $parts);
    }

    /**
     * Ucun imzalamada kullanacağı anahtarlar: güncel anahtar + (süresi dolmadıysa) bir önceki anahtar.
     *
     * @return list<string>
     */
    public function secretsFor(WebhookEndpoint $endpoint): array
    {
        $secrets = [$endpoint->secret];

        if ($endpoint->secret_previous !== null && $endpoint->secret_previous_expires_at?->isFuture()) {
            $secrets[] = $endpoint->secret_previous;
        }

        return $secrets;
    }

    /** Alıcı tarafı doğrulaması (belgelenen algoritmanın referans uygulaması). */
    public function verify(string $header, string $body, string $secret, int $tolerance = self::DEFAULT_TOLERANCE_SECONDS, ?int $now = null): bool
    {
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === [] || abs(($now ?? time()) - $timestamp) > $tolerance) {
            return false;
        }

        $expected = $this->signature($secret, $timestamp, $body);

        foreach ($signatures as $candidate) {
            if (hash_equals($expected, $candidate)) {
                return true;
            }
        }

        return false;
    }
}
