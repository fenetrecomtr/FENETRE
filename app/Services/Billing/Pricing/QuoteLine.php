<?php

namespace App\Services\Billing\Pricing;

use App\Enums\Billing\ItemKind;
use App\Enums\BillingPeriod;

/**
 * Teklifin tek satırı. `unitAmount` tam dönem birim fiyatı, `grossAmount` orantı uygulanmış indirim öncesi tutardır
 * (orantısız satırda ikisi eşittir); `netAmount = grossAmount - discountAmount`, `total = netAmount + taxAmount`.
 */
final readonly class QuoteLine
{
    public function __construct(
        public ItemKind $kind,
        public int $targetId,
        public string $description,
        public BillingPeriod $billingPeriod,
        public string $unitAmount,
        public string $grossAmount,
        public string $discountAmount,
        public string $netAmount,
        public string $taxRate,
        public string $taxAmount,
        public string $total,
        public ?int $prorationDays = null,
        public ?int $prorationTotalDays = null,
    ) {}
}
