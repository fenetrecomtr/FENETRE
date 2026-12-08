<?php

namespace App\Services\Billing\Invoicing;

/** Faturaya kopyalanan satıcı kimliği anlık görüntüsü. */
final readonly class SellerIdentity
{
    public function __construct(
        public string $name,
        public ?string $taxOffice = null,
        public ?string $taxId = null,
        public ?string $address = null,
        public ?string $email = null,
        public ?string $phone = null,
    ) {}
}
