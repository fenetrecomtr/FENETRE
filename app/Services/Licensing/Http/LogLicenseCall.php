<?php

namespace App\Services\Licensing\Http;

use App\Enums\Licensing\LicenseEndpoint;
use App\Services\Licensing\LicenseCallRecorder;
use App\Services\Licensing\RequestContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * En dış ara katman: her çağrıya istek kimliği (ULID) verir, cevaba `X-Request-Id` ve `Cache-Control: no-store`
 * ekler ve çağrıyı istek günlüğüne yazar. Cevap başarılı da hatalı da olsa (doğrulama, oran sınırı) kayıt düşer.
 */
final class LogLicenseCall
{
    public function __construct(private readonly LicenseCallRecorder $recorder) {}

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);
        ProxyMisconfigurationSignal::observe($request);
        $requestId = (string) Str::ulid();
        $request->attributes->set(RequestContext::REQUEST_ID_ATTRIBUTE, $requestId);

        $response = $next($request);

        $response->headers->set('X-Request-Id', $requestId);
        $response->headers->set('Cache-Control', 'no-store');

        $endpoint = LicenseEndpoint::forRouteName($request->route()?->getName());

        if ($endpoint !== null) {
            $this->recorder->record($request, $response, $endpoint, (int) ((hrtime(true) - $startedAt) / 1_000_000));
        }

        return $response;
    }
}
