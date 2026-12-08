<?php

namespace App\Services\Billing\Pricing;

/** Orantılı hesap sonucu: bedel ve kullanılan gün sayıları. */
final readonly class ProrationResult
{
    public function __construct(
        public string $amount,
        public int $remainingDays,
        public int $totalDays,
    ) {}
}
