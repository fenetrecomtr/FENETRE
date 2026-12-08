<?php

namespace App\Services\Billing\Pricing;

use App\Contracts\Billing\MoneyCalculator;

/**
 * Dönem ortasında eklenen kalemin orantılı bedeli: `birim × kalan_gün / toplam_gün`.
 * Kalan gün yukarı yuvarlanır (başlamış gün tam sayılır); bedel birim fiyatı asla aşmaz.
 */
final class ProrationCalculator
{
    private const SECONDS_PER_DAY = 86400;

    public function __construct(private readonly MoneyCalculator $money) {}

    public function prorate(string $unitAmount, ProrationWindow $window, string $currency): ProrationResult
    {
        $total = max(1, (int) ceil(($window->periodEnd->getTimestamp() - $window->periodStart->getTimestamp()) / self::SECONDS_PER_DAY));
        $remaining = (int) ceil(($window->periodEnd->getTimestamp() - $window->now->getTimestamp()) / self::SECONDS_PER_DAY);
        $remaining = max(0, min($remaining, $total));

        $amount = $this->money->ratio($unitAmount, $remaining, $total, $currency);

        if ($this->money->compare($amount, $this->money->round($unitAmount, $currency)) > 0) {
            $amount = $this->money->round($unitAmount, $currency);
        }

        return new ProrationResult($amount, $remaining, $total);
    }
}
