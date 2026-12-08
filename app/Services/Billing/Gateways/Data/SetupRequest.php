<?php

namespace App\Services\Billing\Gateways\Data;

/** Kart ekleme/güncelleme oturumu isteği. */
final readonly class SetupRequest
{
    /** @param  array<string, string>  $metadata */
    public function __construct(
        public string $customerEmail,
        public string $locale,
        public string $returnUrl,
        public string $cancelUrl,
        public ?string $customerReference = null,
        public array $metadata = [],
    ) {}
}
