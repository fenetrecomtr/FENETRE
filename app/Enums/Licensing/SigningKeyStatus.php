<?php

namespace App\Enums\Licensing;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** İmza anahtarının yaşam döngüsü: sıradaki, etkin, emekli. */
enum SigningKeyStatus: string implements HasColor, HasIcon, HasLabel
{
    case Next = 'next';
    case Active = 'active';
    case Retired = 'retired';

    public function getLabel(): string
    {
        return __('license.key_statuses.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Next => 'info',
            self::Active => 'success',
            self::Retired => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Next => Heroicon::OutlinedForward,
            self::Active => Heroicon::OutlinedKey,
            self::Retired => Heroicon::OutlinedArchiveBox,
        };
    }
}
