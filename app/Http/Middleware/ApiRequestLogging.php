<?php

namespace App\Http\Middleware;

use App\Models\Api\ApiRequestLog;
use App\Models\Api\PersonalAccessToken;
use App\Services\Api\RequestLogMasker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Her API isteğini `api_request_logs` tablosuna yazar (yanıt gönderildikten sonra, `terminate` aşamasında).
 * Gövde ve başlık saklanmaz; yol sorgu dizesinden arındırılır. Günlük yazımı hatası isteği asla bozmaz.
 */
class ApiRequestLogging
{
    private const STARTED_AT = 'api_started_at';

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::STARTED_AT, microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $token = $request->attributes->get(ApiAuthenticate::TOKEN_ATTRIBUTE);
        $startedAt = (float) $request->attributes->get(self::STARTED_AT, microtime(true));

        try {
            ApiRequestLog::query()->create([
                'request_id' => $request->headers->get(RequestId::HEADER),
                'token_id' => $token instanceof PersonalAccessToken ? $token->getKey() : null,
                'user_id' => $token instanceof PersonalAccessToken ? $token->tokenable_id : null,
                'method' => substr($request->method(), 0, 7),
                'path' => RequestLogMasker::path($request->getRequestUri()),
                'route_name' => mb_substr((string) $request->route()?->getName(), 0, 80) ?: null,
                'status' => $response->getStatusCode(),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'ip' => (string) $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
