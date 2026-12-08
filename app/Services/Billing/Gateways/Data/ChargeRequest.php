<?php

namespace App\Services\Billing\Gateways\Data;

/** Kayıtlı yöntemle kullanıcısız çekim isteği (yenileme). */
final readonly class ChargeRequest
{
    /** @param  array<string, string>  $metadata */
    public function __construct(
        public string $paymentPublicId,
        public string $amount,
        public string $currency,
        public string $methodReference,
        public ?string $customerReference,
        public string $description,
        public array $metadata = [],
        public ?BuyerDetails $buyer = null,
    ) {}
}
