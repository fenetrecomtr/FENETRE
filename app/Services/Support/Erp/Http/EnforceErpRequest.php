<?php

namespace App\Services\Support\Erp\Http;

use App\Services\Support\Erp\Exceptions\SupportErpException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * ERP destek ucunun kapısı: istek kimliği, HTTPS zorunluluğu, IP başına oran sınırı, JSON-only ve gövde boyutu.
 * Doğrulama (alan biçimleri) Form Request'te, kimlik doğrulama `LicenseContextGateway`'dedir.
 */
final class EnforceErpRequest
{
    /** İstek kimliğinin istek niteliğindeki adı (hata cevabı ve yanıt başlığı için). */
    public const REQUEST_ID_ATTRIBUTE = 'support_erp.request_id';

    public function handle(Request $request, Closure $next): Response
    {
        $requestId = (string) Str::ulid();
        $request->attributes->set(self::REQUEST_ID_ATTRIBUTE, $requestId);
        $request->headers->set('Accept', 'application/json');

        if ((bool) config('support.erp.require_https') && ! $request->isSecure()) {
            throw SupportErpException::httpsRequired();
        }

        $this->limitByIp($request);
        $this->assertWellFormedBody($request);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    private function limitByIp(Request $request): void
    {
        $key = 'support-erp:ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, (int) config('support.erp.limits.per_ip_per_minute'))) {
            throw SupportErpException::rateLimited(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, 60);
    }

    private function assertWellFormedBody(Request $request): void
    {
        if (! $request->isJson()) {
            throw SupportErpException::unsupportedMediaType();
        }

        $body = $request->getContent();

        if (strlen($body) > (int) config('support.erp.max_body_bytes')) {
            throw SupportErpException::payloadTooLarge();
        }

        $decoded = json_decode($body, true);

        if (! is_array($decoded) || ($decoded !== [] && array_is_list($decoded))) {
            throw SupportErpException::malformedJson();
        }
    }
}
