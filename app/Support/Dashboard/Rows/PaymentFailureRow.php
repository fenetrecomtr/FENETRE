<?php

namespace App\Support\Dashboard\Rows;

use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Başarısız ödeme satırı.
 * Kimlik olarak yalnızca `public_id` (ULID) taşınır; iç `id` ve ham lisans anahtarı dışarı çıkmaz.
 */
final readonly class PaymentFailureRow
{
    public function __construct(
        public string $publicId,
        public string $customerName,
        public Money $amount,
        public string $reason,
        public CarbonImmutable $failedAt,
    ) {}
}
