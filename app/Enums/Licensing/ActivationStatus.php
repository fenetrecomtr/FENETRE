<?php

namespace App\Enums\Licensing;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Lisansın bir alan adına bağının durumu; sıfırlanan bağ silinmez, `released` olur. */
enum ActivationStatus: string implements HasColor, HasIcon, HasLabel
{
    case Active = 'active';
    case Released = 'released';

    public function getLabel(): string
    {
        return __('license.activation_statuses.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Released => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Active => Heroicon::OutlinedLink,
            self::Released => Heroicon::OutlinedLinkSlash,
        };
    }
}
