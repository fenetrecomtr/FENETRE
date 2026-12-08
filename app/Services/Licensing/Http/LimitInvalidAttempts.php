<?php

namespace App\Services\Licensing\Http;

use App\Enums\Licensing\CheckOutcome;
use App\Services\Licensing\CallRecord;
use App\Services\Licensing\Exceptions\LicenseApiException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kaba kuvvet freni: bir IP'nin `invalid` sonuç alan çağrıları dakikada sınırı aşarsa 429 verilir.
 * Yalnızca `invalid` sonuçlar sayılır; geçerli çağrılar bu sayaca dokunmaz.
 */
final class LimitInvalidAttempts
{
    private const WINDOW_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $key = 'license-invalid:'.$request->ip();
        $maximum = (int) config('licensing.limits.invalid_per_minute');

        if (RateLimiter::tooManyAttempts($key, $maximum)) {
            throw LicenseApiException::rateLimited(RateLimiter::availableIn($key));
        }

        $response = $next($request);

        if (CallRecord::of($request)?->outcome === CheckOutcome::Invalid) {
            RateLimiter::hit($key, self::WINDOW_SECONDS);
        }

        return $response;
    }
}
