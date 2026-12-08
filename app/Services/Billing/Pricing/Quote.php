<?php

namespace App\Services\Billing\Pricing;

use App\Enums\BillingPeriod;
use App\Models\Billing\Coupon;
use App\Services\Billing\Tax\TaxDecision;

/**
 * Hesaplanmış fiyat teklifi (sunucu tarafında üretilir). `subtotal` indirim öncesi toplamdır;
 * `total = subtotal - discountTotal + taxTotal`. Raporlama alanları kur anlık görüntüsüdür (kur yoksa null).
 */
final readonly class Quote
{
    /** @param  list<QuoteLine>  $lines */
    public function __construct(
        public string $currency,
        public BillingPeriod $billingPeriod,
        public array $lines,
        public string $subtotal,
        public string $discountTotal,
        public string $taxTotal,
        public string $total,
        public TaxDecision $tax,
        public ?Coupon $coupon = null,
        public bool $freeUntilRenewal = false,
        public ?string $reportingCurrency = null,
        public ?string $fxRate = null,
        public ?string $reportingTotal = null,
    ) {}
}
