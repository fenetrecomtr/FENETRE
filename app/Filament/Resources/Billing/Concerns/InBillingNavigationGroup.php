<?php

namespace App\Filament\Resources\Billing\Concerns;

use UnitEnum;

/** Kaynağı "Faturalama" menü grubuna yerleştirir (grup adı çeviri dosyasından gelir). */
trait InBillingNavigationGroup
{
    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.billing');
    }
}
