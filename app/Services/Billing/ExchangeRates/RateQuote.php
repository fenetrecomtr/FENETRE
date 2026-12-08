<?php

namespace App\Services\Billing\ExchangeRates;

use App\Enums\Billing\ExchangeRateSource;
use Carbon\CarbonImmutable;

/** Kur kaynağından gelen tek kur: 1 birim `base` = `rate` birim `quote`. */
final readonly class RateQuote
{
    public function __construct(
        public string $base,
        public string $quote,
        public string $rate,
        public CarbonImmutable $date,
        public ExchangeRateSource $source,
    ) {}
}
