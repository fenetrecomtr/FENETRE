<?php

namespace App\Enums\Licensing;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Bir lisans API çağrısının sonucu (istek günlüğü). */
enum CheckOutcome: string implements HasColor, HasIcon, HasLabel
{
    case Active = 'active';
    case Invalid = 'invalid';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case DomainMismatch = 'domain_mismatch';
    case ValidationFailed = 'validation_failed';
    case RateLimited = 'rate_limited';
    case SigningUnavailable = 'signing_unavailable';
    case LinkInvalid = 'link_invalid';
    case NotFound = 'not_found';
    case Error = 'error';

    public function getLabel(): string
    {
        return __('license.outcomes.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Invalid => 'warning',
            self::Expired => 'warning',
            self::Suspended => 'warning',
            self::DomainMismatch => 'warning',
            self::ValidationFailed => 'gray',
            self::RateLimited => 'gray',
            self::SigningUnavailable => 'danger',
            self::LinkInvalid => 'warning',
            self::NotFound => 'gray',
            self::Error => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Active => Heroicon::OutlinedCheckCircle,
            self::Invalid => Heroicon::OutlinedXCircle,
            self::Expired => Heroicon::OutlinedClock,
            self::Suspended => Heroicon::OutlinedPauseCircle,
            self::DomainMismatch => Heroicon::OutlinedGlobeAlt,
            self::ValidationFailed => Heroicon::OutlinedExclamationCircle,
            self::RateLimited => Heroicon::OutlinedNoSymbol,
            self::SigningUnavailable => Heroicon::OutlinedKey,
            self::LinkInvalid => Heroicon::OutlinedLinkSlash,
            self::NotFound => Heroicon::OutlinedQuestionMarkCircle,
            self::Error => Heroicon::OutlinedExclamationTriangle,
        };
    }
}
