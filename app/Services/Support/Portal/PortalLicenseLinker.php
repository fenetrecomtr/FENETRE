<?php

namespace App\Services\Support\Portal;

use App\Enums\Licensing\LicenseEndpoint;
use App\Services\Licensing\LicenseResolver;
use App\Services\Licensing\RequestContext;
use App\Services\Support\Erp\ErpLicenseContext;
use Illuminate\Support\Str;

/**
 * Genel formdaki isteğe bağlı "lisans anahtarı + alan adı" çiftini doğrular. Çözümleme ERP ucundakiyle aynıdır
 * (`LicenseResolver`); başarılıysa talep lisansa/müşteriye bağlanır ve istekçi doğrulanmış sayılır.
 *
 * Anahtar tahmin oracle'ı olmaması için başarısızlık SESSİZDİR: çağıran yalnız `null` alır, ziyaretçiye hiçbir fark
 * gösterilmez. Deneme sayısı IP başına saatte sınırlıdır (`support.portal.limits.license_probe_per_ip_hour`).
 */
class PortalLicenseLinker
{
    public function __construct(
        private readonly LicenseResolver $resolver,
        private readonly PortalThrottle $throttle,
        private readonly PortalConfig $config,
    ) {}

    public function resolve(?string $key, ?string $domain, string $ip): ?ErpLicenseContext
    {
        $key = trim((string) $key);
        $domain = mb_strtolower(trim((string) $domain));

        if ($key === '' || $domain === '' || ! $this->throttle->allow('license-probe', $ip, $this->config->limit('license_probe_per_ip_hour'), 3600)) {
            return null;
        }

        $resolution = $this->resolver->resolve($key, $domain, LicenseEndpoint::Check, new RequestContext((string) Str::ulid(), $ip));

        if (! $resolution->isActive() || $resolution->license === null || $resolution->activation === null) {
            return null;
        }

        return new ErpLicenseContext($resolution->license, $resolution->activation, $ip);
    }
}
