<?php

namespace App\Services\Webhooks;

use App\Models\Api\WebhookEndpoint;

/** Webhook gizli anahtarı üretimi ve döndürme. Eski anahtar 24 saat çift imza için geçerli kalır. */
class WebhookSecretRotator
{
    /** Önek, anahtarın webhook sırrı olduğunu gösterir (sızıntı taramasında tanınır). */
    public const PREFIX = 'whsec_';

    /** Döndürme sonrası eski anahtarın geçerli kaldığı süre (saat). */
    public const GRACE_HOURS = 24;

    /** 32 bayt rastgele, URL-güvenli base64 anahtar. */
    public function generate(): string
    {
        return self::PREFIX.rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    /**
     * Yeni anahtar üretir ve uca yazar; eskisi `secret_previous` olarak 24 saat tutulur.
     *
     * @return string Yeni anahtarın düz değeri (yalnız bu çağrıda görülebilir).
     */
    public function rotate(WebhookEndpoint $endpoint): string
    {
        $plain = $this->generate();

        $endpoint->forceFill([
            'secret_previous' => $endpoint->secret,
            'secret_previous_expires_at' => now()->addHours(self::GRACE_HOURS),
            'secret' => $plain,
        ])->save();

        return $plain;
    }
}
