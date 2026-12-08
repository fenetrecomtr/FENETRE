<?php

namespace App\Services\Billing\Pricing;

use App\Enums\Billing\ItemKind;
use RuntimeException;

/** Kalemin seçilen para birimi ve dönemde satılabilir fiyatı yok (eksik fiyat satırı = o para biriminde satılamaz). */
final class PriceUnavailable extends RuntimeException
{
    public function __construct(public readonly ItemKind $kind, public readonly int $targetId, string $currency, string $period)
    {
        parent::__construct(sprintf('%s #%d için %s/%s fiyatı tanımlı değil.', $kind->value, $targetId, $currency, $period));
    }
}
