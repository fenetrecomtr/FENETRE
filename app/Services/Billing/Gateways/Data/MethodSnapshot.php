<?php

namespace App\Services\Billing\Gateways\Data;

/** Kart ekleme oturumunda sağlayıcıda saklanan yeniden kullanılabilir yöntemin özeti (kart numarası/CVV hiçbir zaman gelmez). */
final readonly class MethodSnapshot
{
    public function __construct(
        public string $methodReference,
        public ?string $customerReference = null,
        public ?string $brand = null,
        public ?string $last4 = null,
        public ?int $expMonth = null,
        public ?int $expYear = null,
    ) {}
}
