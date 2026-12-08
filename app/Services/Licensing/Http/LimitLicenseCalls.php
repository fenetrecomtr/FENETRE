<?php

namespace App\Services\Licensing\Http;

use App\Services\Licensing\Exceptions\LicenseApiException;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adlandırılmış oran sınırlayıcıyı (`RateLimiter::for`) uygular; aşımda imzasız 429 + `Retry-After` verir.
 *
 * Framework'ün `throttle` ara katmanı yerine bu sınıf kullanılır: framework ara katmanı öncelik sıralamasıyla
 * her zaman `LogLicenseCall` ÖNÜNE alınır; böylece 429 cevapları istek günlüğüne ve `X-Request-Id` başlığına
 * ulaşmazdı. Bu ara katman sıralamada yerini korur. Kullanım: `LimitLicenseCalls::class.':license-check'`.
 */
final class LimitLicenseCalls
{
    public function handle(Request $request, Closure $next, string $limiterName): Response
    {
        $resolver = RateLimiter::limiter($limiterName);

        /** @var list<Limit> $limits */
        $limits = $resolver === null ? [] : Arr::wrap($resolver($request));

        // Önce tüm sınırlar denetlenir; ancak hiçbiri aşılmadıysa sayaçlar artırılır.
        foreach ($limits as $limit) {
            $key = $this->keyOf($limiterName, $limit);

            if (RateLimiter::tooManyAttempts($key, $limit->maxAttempts)) {
                throw LicenseApiException::rateLimited(RateLimiter::availableIn($key));
            }
        }

        foreach ($limits as $limit) {
            RateLimiter::hit($this->keyOf($limiterName, $limit), $limit->decaySeconds);
        }

        return $next($request);
    }

    /** Aynı sınırlayıcının farklı süreli sınırları (dakika/saat) ayrı sayaçlarda tutulur. */
    private function keyOf(string $limiterName, Limit $limit): string
    {
        return 'license-limit:'.$limiterName.':'.$limit->decaySeconds.':'.$limit->key;
    }
}
