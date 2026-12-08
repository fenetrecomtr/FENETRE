<?php

namespace App\Support\Dashboard\Rows;

use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Yaklaşan abonelik yenilemesi.
 * Kimlik olarak yalnızca `public_id` (ULID) taşınır; iç `id` ve ham lisans anahtarı dışarı çıkmaz.
 */
final readonly class RenewalRow
{
    public function __construct(
        public string $publicId,
        public string $customerName,
        public Money $amount,
        public CarbonImmutable $renewsAt,
    ) {}
}
