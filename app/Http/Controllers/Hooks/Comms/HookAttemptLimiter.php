<?php

namespace App\Http\Controllers\Hooks\Comms;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sağlayıcı kancalarında yoklama sınırı. İmzası geçerli istek HİÇBİR ZAMAN sınırlanmaz (kova ona bakmaz); yalnız
 * doğrulanamayan istekler IP başına sayılır ve sınır aşılınca reddi 401 yerine 429 olur. Böylece gerçek sağlayıcının
 * yoğun trafiği, aynı IP kovasını paylaşan bir saldırganın yarattığı yük yüzünden 429 almaz.
 */
final class HookAttemptLimiter
{
    /** IP başına dakikada izin verilen başarısız doğrulama; aşılınca yanıt 429 olur. */
    private const MAX_FAILURES_PER_MINUTE = 30;

    /** Doğrulanamayan istek için yanıt: normalde 401, sınır aşıldıysa 429. */
    public static function reject(Request $request, string $status): JsonResponse
    {
        $key = 'comms-hook-failures:'.$request->ip();
        RateLimiter::hit($key, 60);

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILURES_PER_MINUTE)) {
            return response()->json(['status' => 'too_many_failed_attempts'], 429, ['Retry-After' => (string) RateLimiter::availableIn($key)]);
        }

        return response()->json(['status' => $status], 401);
    }
}
