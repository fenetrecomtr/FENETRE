<?php

namespace App\Events\Monitoring;

use App\Models\Monitoring\InstallationMonitor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;

/** Bir izleyicinin TLS sertifikası uyarı eşiği (`tls_warn_days`) içine girdi; sertifika başına bir kez yayınlanır. */
final class TlsExpiryApproaching
{
    use Dispatchable;

    public function __construct(
        public readonly InstallationMonitor $monitor,
        public readonly CarbonImmutable $expiresAt,
        public readonly int $daysLeft,
    ) {}
}
