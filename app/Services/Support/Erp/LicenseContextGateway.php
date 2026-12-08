<?php

namespace App\Services\Support\Erp;

use App\Enums\Licensing\LicenseEndpoint;
use App\Services\Licensing\LicenseResolver;
use App\Services\Licensing\RequestContext;
use App\Services\Support\Erp\Exceptions\SupportErpException;
use App\Services\Support\Erp\Http\EnforceErpRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Lisans anahtarı + alan adı -> destek bağlamı. Doğrulama lisans sunucusunun kendi `LicenseResolver`'ı ile BİREBİR aynıdır
 * (anahtar özeti, durum, süre, etkin alan adı bağı). Reddedilen her çağrı aynı `license_not_entitled` cevabını verir ve
 * IP başına geçersiz-deneme frenine sayılır; anahtarın var olup olmadığı dışarıdan anlaşılamaz.
 */
class LicenseContextGateway
{
    private const INVALID_WINDOW_SECONDS = 60;

    public function __construct(private readonly LicenseResolver $resolver) {}

    /** @throws SupportErpException */
    public function authenticate(string $key, string $domain, Request $request): ErpLicenseContext
    {
        $ip = $request->ip() ?? '0.0.0.0';
        $brake = 'support-erp:invalid:'.$ip;

        if (RateLimiter::tooManyAttempts($brake, (int) config('support.erp.limits.invalid_per_ip_per_minute'))) {
            throw SupportErpException::rateLimited(RateLimiter::availableIn($brake));
        }

        $resolution = $this->resolver->resolve($key, $domain, LicenseEndpoint::Check, new RequestContext(
            requestId: (string) $request->attributes->get(EnforceErpRequest::REQUEST_ID_ATTRIBUTE),
            ip: $ip,
        ));

        if (! $resolution->isActive() || $resolution->license === null || $resolution->activation === null) {
            RateLimiter::hit($brake, self::INVALID_WINDOW_SECONDS);

            throw SupportErpException::notEntitled();
        }

        return new ErpLicenseContext($resolution->license, $resolution->activation, $ip);
    }
}
