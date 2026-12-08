<?php

namespace App\Enums\Licensing;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Lisans kaydının yönetici tarafından verilen durumu (süre dolumu ayrıca `expires_at` ile belirlenir). */
enum LicenseStatus: string implements HasColor, HasIcon, HasLabel
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Revoked = 'revoked';

    public function getLabel(): string
    {
        return __('license.statuses.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspended => 'warning',
            self::Revoked => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Active => Heroicon::OutlinedCheckCircle,
            self::Suspended => Heroicon::OutlinedPauseCircle,
            self::Revoked => Heroicon::OutlinedXCircle,
        };
    }
}
