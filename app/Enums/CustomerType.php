<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Müşteri türü: kişi veya kuruluş. */
enum CustomerType: string implements HasColor, HasIcon, HasLabel
{
    case Individual = 'individual';
    case Organization = 'organization';

    public function getLabel(): string
    {
        return __('customers.types.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Individual => 'gray',
            self::Organization => 'info',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Individual => Heroicon::OutlinedUser,
            self::Organization => Heroicon::OutlinedBuildingOffice2,
        };
    }
}
