<?php

namespace App\Services\Billing\Subscriptions;

use App\Enums\BillingPeriod;
use App\Models\Billing\Subscription;
use Carbon\CarbonImmutable;

/**
 * Dönem aritmetiği. Çıpa `started_at` gününe göre hesaplanır (31'inde başlayan abonelik ay sonuna kenetlenir ama
 * sonraki dönemde yine 31'ine döner); sürekli "dönem sonu + 1 ay" eklemek günü kaydırırdı.
 */
final class SubscriptionClock
{
    /** Güvenlik sınırı: sonsuz döngüye girmemek için en çok bu kadar dönem ileri sarılır. */
    private const MAX_PERIODS = 1200;

    /** Aboneliğin mevcut dönem sonundan sonraki dönem sonu. */
    public function nextPeriodEnd(Subscription $subscription): CarbonImmutable
    {
        $anchor = $subscription->started_at;
        $step = $this->months($subscription->billing_period);

        for ($n = 1; $n < self::MAX_PERIODS; $n++) {
            $candidate = $anchor->addMonthsNoOverflow($n * $step);

            if ($candidate->gt($subscription->current_period_end)) {
                return $candidate;
            }
        }

        return $subscription->current_period_end->addMonthsNoOverflow($step);
    }

    /** Yeni dönemin ilk bitişi: başlangıçtan bir dönem sonrası. */
    public function firstPeriodEnd(CarbonImmutable $start, BillingPeriod $period): CarbonImmutable
    {
        return $start->addMonthsNoOverflow($this->months($period));
    }

    /** Yenileme faturasının kesileceği an: dönem sonundan `renewal_lead_days` gün önce. */
    public function nextInvoiceAt(CarbonImmutable $periodEnd, BillingPeriod $period): CarbonImmutable
    {
        return $periodEnd->subDays((int) config('billing.renewal_lead_days.'.$period->value, 5));
    }

    private function months(BillingPeriod $period): int
    {
        return $period === BillingPeriod::Yearly ? 12 : 1;
    }
}
