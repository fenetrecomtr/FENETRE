<?php

namespace App\Services\Support\Portal;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Portal eylemleri için oran sınırı (Livewire eylemleri ve oturumsuz uçlar için ortak). Anahtar ham değer yerine
 * özetlenir; böylece e-posta adresi önbellek anahtarında düz metin olarak bulunmaz.
 */
class PortalThrottle
{
    /** Eylemi sayar ve sınır aşılmadıysa true döner. */
    public function allow(string $bucket, string $subject, int $maxAttempts, int $decaySeconds): bool
    {
        $key = 'support-portal:'.$bucket.':'.hash('sha256', mb_strtolower($subject));

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return false;
        }

        RateLimiter::hit($key, $decaySeconds);

        return true;
    }

    /** Sayaç artırmadan: sınır doldu mu? */
    public function exhausted(string $bucket, string $subject, int $maxAttempts): bool
    {
        return RateLimiter::tooManyAttempts('support-portal:'.$bucket.':'.hash('sha256', mb_strtolower($subject)), $maxAttempts);
    }
}
