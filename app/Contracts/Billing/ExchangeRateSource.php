<?php

namespace App\Contracts\Billing;

use App\Services\Billing\ExchangeRates\RateQuote;

/** Kur kaynağı sözleşmesi: günlük kurları dış bir yayıncıdan okur (v1 sürücüsü merkez bankası). */
interface ExchangeRateSource
{
    /**
     * Kaynağın yayımladığı güncel kurlar.
     *
     * @return list<RateQuote>
     */
    public function fetch(): array;
}
