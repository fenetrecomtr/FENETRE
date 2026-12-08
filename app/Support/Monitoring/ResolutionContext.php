<?php

namespace App\Support\Monitoring;

use Carbon\CarbonImmutable;

/**
 * Görünen durumu belirlerken izleyici dışından gelen bağlam: şimdiki zaman, bakım penceresi ve izleme
 * motorunun nabzı. Motor durmuşsa bayatlık hesaplanmaz (kendi hatamızı kurulumlara yüklemeyiz).
 */
final readonly class ResolutionContext
{
    public function __construct(
        public CarbonImmutable $now,
        public Thresholds $thresholds,
        public bool $inMaintenance = false,
        public bool $engineHealthy = true,
    ) {}
}
