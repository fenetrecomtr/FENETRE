<?php

namespace App\Filament\Resources\Support\Concerns;

use UnitEnum;

/** Destek kaynaklarının ortak menü yerleşimi: hepsi "Destek" grubunda, `$navigationSort` ile sıralanır. */
trait InSupportNavigation
{
    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.support');
    }
}
