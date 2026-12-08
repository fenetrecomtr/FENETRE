<?php

namespace App\Services\Monitoring\Probe;

use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;

/** Sunucunun TLS sertifikasının bitiş tarihini okur. Testlerde sahtelenebilmesi için arayüzdür. */
#[Bind(StreamCertificateReader::class)]
interface CertificateReader
{
    /** Bağlantı `$ip` adresine kurulur, sertifika `$host` adı (SNI) için istenir; okunamazsa null. */
    public function expiresAt(string $host, string $ip, int $timeoutSeconds): ?CarbonImmutable;
}
