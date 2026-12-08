<?php

namespace App\Services\Billing\Coupons;

use App\Enums\Billing\ItemKind;

/** Kuponun indirim hesabına giren kalem: tür, katalog kimliği ve indirim öncesi tutar. */
final readonly class CouponLine
{
    public function __construct(
        public ItemKind $kind,
        public int $targetId,
        public string $grossAmount,
    ) {}
}
