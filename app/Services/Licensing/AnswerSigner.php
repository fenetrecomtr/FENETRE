<?php

namespace App\Services\Licensing;

use App\Models\License;
use App\Services\Licensing\Exceptions\SigningUnavailable;

/**
 * Cevap yükünü RSA PKCS#1 v1.5 + SHA-256 ile imzalar. İmza, `payload` JSON METNİNİN baytları üzerindedir;
 * istemci aynı metni doğrular. Anahtar yoksa fail-closed: `SigningUnavailable` (503), asla imzasız başarı dönmez.
 */
final class AnswerSigner
{
    public function __construct(private readonly SigningKeyManager $keys) {}

    /**
     * @param  array<string, mixed>  $payload  Eylem alanları (alan sırası korunur).
     * @return array{payload: string, signature: string}
     */
    public function sign(array $payload, ?License $license, string $requestId): array
    {
        $key = $this->keys->keyFor($license) ?? throw SigningUnavailable::signingUnavailable();
        $private = $this->keys->privateKey($key);

        $payload['kid'] = $key->kid;
        $payload['request_id'] = $requestId;
        $payload['server_time'] = now()->utc()->toIso8601String();

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if (! openssl_sign($json, $signature, $private, OPENSSL_ALGO_SHA256)) {
            while (openssl_error_string() !== false) {
                // Ayrıntı dışarı sızmaz.
            }

            throw SigningUnavailable::signingUnavailable();
        }

        return ['payload' => $json, 'signature' => base64_encode($signature)];
    }
}
