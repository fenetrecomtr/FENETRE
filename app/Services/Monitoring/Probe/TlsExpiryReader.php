<?php

namespace App\Services\Monitoring\Probe;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Sertifika bitiş tarihini önbellekli okur: her dakikalık denetimde fazladan el sıkışması yapılmaz,
 * tarih birkaç saatte bir tazelenir (sertifika yenilemesi en geç o kadar sürede görünür).
 */
class TlsExpiryReader
{
    private const CACHE_HOURS = 6;

    public function __construct(private readonly CertificateReader $reader) {}

    public function read(ResolvedAddress $address, int $timeoutSeconds, bool $refresh = false): ?CarbonImmutable
    {
        $key = 'monitoring:tls:'.$address->host;

        if (! $refresh && ($cached = Cache::get($key)) !== null) {
            return CarbonImmutable::createFromTimestampUTC((int) $cached);
        }

        $expiresAt = $this->reader->expiresAt($address->host, $address->ip, $timeoutSeconds);

        if ($expiresAt !== null) {
            Cache::put($key, $expiresAt->getTimestamp(), now()->addHours(self::CACHE_HOURS));
        }

        return $expiresAt;
    }
}
