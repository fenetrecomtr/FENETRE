<?php

namespace App\Enums\Licensing;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Lisans başına modül istisnasının etkisi: plana ek modül veya plandan çıkarılan modül. */
enum ModuleGrantEffect: string implements HasColor, HasIcon, HasLabel
{
    case Grant = 'grant';
    case Deny = 'deny';

    public function getLabel(): string
    {
        return __('license.grant_effects.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Grant => 'success',
            self::Deny => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Grant => Heroicon::OutlinedPlusCircle,
            self::Deny => Heroicon::OutlinedMinusCircle,
        };
    }
}
