<?php

namespace App\Services\Billing\Checkout;

/** Fatura bilgisi formundan gelen alıcı verisi (doğrulanmış, ham). */
final readonly class CheckoutBuyer
{
    public function __construct(
        public string $name,
        public string $email,
        public string $country,
        public ?string $taxId,
        public ?string $taxOffice,
        public ?string $city,
        public ?string $postalCode,
        public ?string $address,
        public string $locale,
    ) {}
}
