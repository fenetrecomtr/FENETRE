<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Müşteri durumu. */
enum CustomerStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Passive = 'passive';

    public function getLabel(): string
    {
        return __('customers.statuses.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Passive => 'gray',
        };
    }
}
