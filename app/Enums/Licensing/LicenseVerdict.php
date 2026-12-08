<?php

namespace App\Enums\Licensing;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** ERP istemcisine imzalı cevapla bildirilen lisans sonucu (istemci sözleşmesindeki `status` değerleri). */
enum LicenseVerdict: string implements HasColor, HasIcon, HasLabel
{
    case Active = 'active';
    case Invalid = 'invalid';
    case Expired = 'expired';
    case DomainMismatch = 'domain_mismatch';
    case Suspended = 'suspended';

    public function getLabel(): string
    {
        return __('license.verdicts.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Invalid => 'danger',
            self::Expired => 'warning',
            self::DomainMismatch => 'warning',
            self::Suspended => 'warning',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Active => Heroicon::OutlinedCheckCircle,
            self::Invalid => Heroicon::OutlinedXCircle,
            self::Expired => Heroicon::OutlinedClock,
            self::DomainMismatch => Heroicon::OutlinedGlobeAlt,
            self::Suspended => Heroicon::OutlinedPauseCircle,
        };
    }
}
