<?php

namespace App\Http\Middleware;

use App\Models\Api\PersonalAccessToken;
use App\Services\Api\ApiOptions;
use App\Services\Api\Problem;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * `Idempotency-Key` başlığı taşıyan yazma isteklerini (POST) tekrar güvenli yapar: aynı jeton + aynı anahtar + aynı gövde
 * ikinci kez gelirse işlem yinelenmez, ilk yanıt `Idempotent-Replayed: true` ile döner. Aynı anahtarla farklı gövde 422 alır.
 * Başlık yoksa istek olduğu gibi işlenir (anahtar isteğe bağlıdır). Yalnız 5xx olmayan yanıtlar saklanır.
 */
class ApiIdempotency
{
    private const KEY_PATTERN = '/^[\x21-\x7E]{1,255}$/';

    /** Eşzamanlı aynı anahtarlı isteklerin birbirini beklediği en uzun süre (saniye). */
    private const LOCK_SECONDS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->headers->get('Idempotency-Key');
        $token = $request->attributes->get(ApiAuthenticate::TOKEN_ATTRIBUTE);

        if ($request->isMethodSafe() || $key === null || ! $token instanceof PersonalAccessToken) {
            return $next($request);
        }

        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            return Problem::response(400, 'idempotency_key_invalid');
        }

        $fingerprint = sha1($request->method().'|'.$request->getPathInfo().'|'.$request->getContent());
        $cacheKey = 'api-idempotency:'.$token->getKey().':'.sha1($key);

        $lock = Cache::lock($cacheKey.':lock', self::LOCK_SECONDS);

        if (! $lock->get()) {
            return Problem::response(409, 'idempotency_in_progress');
        }

        try {
            $stored = Cache::get($cacheKey);

            if (is_array($stored)) {
                return $this->replay($stored, $fingerprint);
            }

            $response = $next($request);

            // İstisnadan doğan yanıt saklanmaz: gövdesi henüz RFC 9457 biçimine çevrilmemiştir (dış katman çevirir), tekrar
            // çalıştırılınca doğru biçimle yeniden üretilir.
            if ($response->getStatusCode() < 500 && ($response->exception ?? null) === null) {
                Cache::put($cacheKey, [
                    'fingerprint' => $fingerprint,
                    'status' => $response->getStatusCode(),
                    'body' => (string) $response->getContent(),
                    'content_type' => (string) $response->headers->get('Content-Type'),
                ], now()->addHours(ApiOptions::idempotencyTtlHours()));
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    private function replay(array $stored, string $fingerprint): Response
    {
        if (($stored['fingerprint'] ?? null) !== $fingerprint) {
            return Problem::response(422, 'idempotency_key_reused');
        }

        $response = new JsonResponse(null, (int) $stored['status'], [
            'Content-Type' => (string) $stored['content_type'],
            'Idempotent-Replayed' => 'true',
        ]);
        $response->setContent((string) $stored['body']);

        return $response;
    }
}
