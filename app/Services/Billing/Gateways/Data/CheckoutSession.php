<?php

namespace App\Services\Billing\Gateways\Data;

use Carbon\CarbonImmutable;

/** Açılan barındırılan ödeme oturumu: müşteri `url` adresine yönlendirilir. */
final readonly class CheckoutSession
{
    public function __construct(
        public string $url,
        public string $providerSessionReference,
        public ?CarbonImmutable $expiresAt = null,
    ) {}
}
