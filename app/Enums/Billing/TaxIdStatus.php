<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Vergi numarası doğrulama sonucu. */
enum TaxIdStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Unchecked = 'unchecked';
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Unavailable = 'unavailable';

    public function getColor(): string
    {
        return match ($this) {
            self::Unchecked => 'gray',
            self::Valid => 'success',
            self::Invalid => 'danger',
            self::Unavailable => 'warning',
        };
    }

    /** Müşteri alanındaki rozetin tasarım sistemi çeşidi (panel rengi `getColor()` ile aynı anlamı taşır). */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Invalid => 'destructive',
            self::Unavailable => 'warning',
            self::Unchecked => 'secondary',
        };
    }
}
