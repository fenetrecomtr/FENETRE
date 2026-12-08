<?php

namespace App\Http\Middleware;

use App\Models\Api\PersonalAccessToken;
use App\Services\Api\ApiOptions;
use App\Services\Api\ApiScope;
use App\Services\Api\Problem;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer kişisel erişim jetonunu doğrular: varlık, iptal, bitiş, sahip hesabının durumu, IP izin listesi ve temel kapsam.
 * Başarısız denemeler IP başına sayılır ve eşik aşılınca o IP geçici engellenir (jeton tahmin saldırısı).
 * Hata ayrıntısı bilinçli belirsizdir: jetonun var olup olmadığı sızdırılmaz.
 */
class ApiAuthenticate
{
    /** Başarısız deneme penceresi (saniye). */
    private const FAILURE_WINDOW = 60;

    /** Jeton "son kullanım" yazımının en sık tekrar süresi (saniye): her istekte yazma yükünü önler. */
    private const TOUCH_INTERVAL = 60;

    /** Jetonun tutulduğu istek özniteliği. */
    public const TOKEN_ATTRIBUTE = 'api_token';

    public function handle(Request $request, Closure $next): Response
    {
        if (! ApiOptions::enabled()) {
            return Problem::response(503, 'api_disabled');
        }

        $failureKey = 'api-auth-failures:'.$request->ip();

        if (RateLimiter::tooManyAttempts($failureKey, ApiOptions::authFailureLimitPerMinute())) {
            return Problem::response(429, 'rate_limited', headers: ['Retry-After' => (string) RateLimiter::availableIn($failureKey)]);
        }

        $token = $this->resolveToken($request);

        if ($token === null) {
            RateLimiter::hit($failureKey, self::FAILURE_WINDOW);

            return Problem::response(401, 'unauthenticated', headers: ['WWW-Authenticate' => 'Bearer']);
        }

        if (! $token->allowsIp($request->ip()) || (ApiOptions::requireIpAllowlist() && ($token->ip_allowlist ?? []) === [])) {
            return Problem::response(403, 'ip_not_allowed');
        }

        if (! $token->can(ApiScope::Access->value)) {
            return Problem::response(403, 'forbidden');
        }

        $this->touch($token, $request);

        auth()->setUser($token->tokenable);
        $request->setUserResolver(static fn () => $token->tokenable);
        $request->attributes->set(self::TOKEN_ATTRIBUTE, $token);

        return $next($request);
    }

    /** Jetonu bulur; geçersiz/iptal/süresi dolmuş veya sahibi kullanılamazsa null. */
    private function resolveToken(Request $request): ?PersonalAccessToken
    {
        $plain = $request->bearerToken();

        if ($plain === null || $plain === '') {
            return null;
        }

        $token = PersonalAccessToken::findToken($plain);

        if (! $token instanceof PersonalAccessToken || $token->isRevoked() || $token->isExpired() || ! $token->ownerIsUsable()) {
            return null;
        }

        return $token;
    }

    private function touch(PersonalAccessToken $token, Request $request): void
    {
        $stale = $token->last_used_at === null || $token->last_used_at->diffInSeconds(now(), true) >= self::TOUCH_INTERVAL;

        if ($stale || $token->last_used_ip !== $request->ip()) {
            $token->forceFill(['last_used_at' => now(), 'last_used_ip' => $request->ip()])->saveQuietly();
        }
    }
}
