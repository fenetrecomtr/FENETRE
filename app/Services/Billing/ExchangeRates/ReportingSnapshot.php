<?php

namespace App\Services\Billing\ExchangeRates;

/** Ödeme anındaki raporlama para birimi karşılığı (kur anlık görüntüsü). */
final readonly class ReportingSnapshot
{
    public function __construct(
        public string $currency,
        public string $rate,
        public string $amount,
    ) {}
}
