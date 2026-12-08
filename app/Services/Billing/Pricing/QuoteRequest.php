<?php

namespace App\Services\Billing\Pricing;

use App\Enums\BillingPeriod;
use App\Models\Customer;
use App\Services\Billing\Tax\TaxContext;

/** Fiyat teklifi isteği: tek para birimi, tek dönem, kalemler, vergi bağlamı ve isteğe bağlı kupon/orantı. */
final readonly class QuoteRequest
{
    /** @param  list<QuoteItem>  $items */
    public function __construct(
        public string $currency,
        public BillingPeriod $billingPeriod,
        public array $items,
        public TaxContext $taxContext,
        public string $locale,
        public ?string $couponCode = null,
        public ?Customer $customer = null,
        public ?ProrationWindow $proration = null,
        public bool $renewal = false,
    ) {}
}
