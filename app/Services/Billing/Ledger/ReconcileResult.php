<?php

namespace App\Services\Billing\Ledger;

use Brick\Math\BigDecimal;

/** Defter bakiyesi ile belgelerden hesaplanan beklenen alacağın karşılaştırması; `drift` sıfır değilse sapma vardır. */
final readonly class ReconcileResult
{
    public function __construct(
        public string $expected,
        public string $actual,
        public string $drift,
    ) {}

    public function isBalanced(): bool
    {
        return BigDecimal::of($this->drift)->isZero();
    }
}
