<?php

namespace App\Filament\Resources\Billing\Concerns;

use UnitEnum;

/** Kaynağı "Sistem" menü grubuna yerleştirir (yapılandırma ve teknik kayıt ekranları). */
trait InSystemNavigationGroup
{
    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.system');
    }
}
