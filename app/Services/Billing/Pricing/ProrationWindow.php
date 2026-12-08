<?php

namespace App\Services\Billing\Pricing;

use Carbon\CarbonImmutable;

/** Mevcut ödenmiş dönem (sınırları) ve hesap anı: dönem ortasında kalem eklerken orantı bundan çıkar. */
final readonly class ProrationWindow
{
    public function __construct(
        public CarbonImmutable $periodStart,
        public CarbonImmutable $periodEnd,
        public CarbonImmutable $now,
    ) {}
}
