<?php

namespace App\Services\Billing\Checkout;

use App\Enums\BillingPeriod;
use App\Services\Billing\Pricing\QuoteItem;

/**
 * Müşterinin seçimi: plan, ek modüller, dönem, para birimi ve kupon kodu. Fiyat içermez; tutarlar sunucuda
 * `PriceQuoter` ile hesaplanır.
 */
final readonly class CheckoutSelection
{
    /** @param  list<int>  $moduleIds */
    public function __construct(
        public int $planId,
        public array $moduleIds,
        public BillingPeriod $period,
        public string $currency,
        public ?string $coupon = null,
    ) {}

    /** @return list<QuoteItem> */
    public function items(): array
    {
        return [
            QuoteItem::plan($this->planId),
            ...array_map(fn (int $id): QuoteItem => QuoteItem::module($id), $this->moduleIds),
        ];
    }
}
