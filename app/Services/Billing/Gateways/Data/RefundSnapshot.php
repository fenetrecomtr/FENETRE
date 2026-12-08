<?php

namespace App\Services\Billing\Gateways\Data;

use App\Enums\Billing\RefundStatus;

/** Sağlayıcıdaki iadenin durumu. */
final readonly class RefundSnapshot
{
    public function __construct(
        public string $providerRefundReference,
        public RefundStatus $status,
        public string $amount,
        public string $currency,
        public ?string $failureCode = null,
    ) {}
}
