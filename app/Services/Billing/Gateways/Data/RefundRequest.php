<?php

namespace App\Services\Billing\Gateways\Data;

/** İade isteği; `refundPublicId` idempotency anahtarıdır. */
final readonly class RefundRequest
{
    public function __construct(
        public string $refundPublicId,
        public string $providerPaymentReference,
        public string $amount,
        public string $currency,
        public ?string $reason = null,
    ) {}
}
