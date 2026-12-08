<?php

namespace App\Services\Billing\Gateways\Data;

/** Barındırılan ödeme sayfasında gösterilen kalem (sağlayıcı kalem toplamı ile tutarın eşit olmasını ister). */
final readonly class CheckoutItem
{
    public function __construct(
        public string $description,
        /** Vergi dahil kalem toplamı (ondalık metin). */
        public string $amount,
    ) {}
}
