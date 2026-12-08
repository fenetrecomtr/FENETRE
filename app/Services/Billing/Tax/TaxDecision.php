<?php

namespace App\Services\Billing\Tax;

use App\Enums\Billing\TaxBlockReason;
use App\Enums\Billing\TaxTreatment;

/**
 * Vergi kararı: uygulanacak muamele, oran (yüzde, ondalık metin) ve fatura notu anahtarı; ya da satışı engelleyen neden.
 * Karar sipariş yerleştirilirken dondurulur ve faturaya kopyalanır.
 */
final readonly class TaxDecision
{
    private function __construct(
        public ?TaxTreatment $treatment,
        public string $rate,
        public ?string $noteKey,
        public ?TaxBlockReason $blockReason,
    ) {}

    public static function apply(TaxTreatment $treatment, string $rate, ?string $noteKey = null): self
    {
        return new self($treatment, $rate, $noteKey, null);
    }

    public static function blocked(TaxBlockReason $reason): self
    {
        return new self(null, '0.0000', null, $reason);
    }

    public function isBlocked(): bool
    {
        return $this->blockReason !== null;
    }
}
