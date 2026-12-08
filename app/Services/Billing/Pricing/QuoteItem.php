<?php

namespace App\Services\Billing\Pricing;

use App\Enums\Billing\ItemKind;

/**
 * Fiyatlanacak plan veya modül. `frozenUnitAmount` verilirse (mevcut abonelik kalemi) katalog fiyatı yerine
 * dondurulmuş birim fiyat kullanılır; müşteri istemcisinden gelen fiyat ise hiçbir yerde kabul edilmez.
 */
final readonly class QuoteItem
{
    private function __construct(
        public ItemKind $kind,
        public int $targetId,
        public ?string $frozenUnitAmount,
    ) {}

    public static function plan(int $planId, ?string $frozenUnitAmount = null): self
    {
        return new self(ItemKind::Plan, $planId, $frozenUnitAmount);
    }

    public static function module(int $moduleId, ?string $frozenUnitAmount = null): self
    {
        return new self(ItemKind::Module, $moduleId, $frozenUnitAmount);
    }
}
