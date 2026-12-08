<?php

namespace App\Http\Middleware;

use App\Models\Api\PersonalAccessToken;
use App\Services\Api\ApiOptions;
use App\Services\Api\Problem;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * API istek hız sınırı (sabit pencere, dakikada). Sayaç jeton başınadır (jetonlar birbirini etkilemez);
 * kimliksiz uçlarda IP başınadır. Sağlayıcıya kayıt gerektirmez: rota önbelleğiyle de çalışır.
 */
class ApiRateLimit
{
    private const WINDOW_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->attributes->get(ApiAuthenticate::TOKEN_ATTRIBUTE);
        $key = $token instanceof PersonalAccessToken ? 'api-v1:token:'.$token->getKey() : 'api-v1:ip:'.$request->ip();
        $limit = ApiOptions::rateLimitPerMinute();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $retryAfter = RateLimiter::availableIn($key);

            return Problem::response(429, 'rate_limited', headers: [
                'Retry-After' => (string) $retryAfter,
                'X-RateLimit-Limit' => (string) $limit,
                'X-RateLimit-Remaining' => '0',
            ]);
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);

        $response = $next($request);

        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) RateLimiter::remaining($key, $limit));

        return $response;
    }
}
