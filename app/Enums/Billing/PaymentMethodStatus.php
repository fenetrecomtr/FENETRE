<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Kayıtlı ödeme yönteminin durumu. */
enum PaymentMethodStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Active = 'active';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Expired => 'warning',
            self::Revoked => 'gray',
            self::Failed => 'danger',
        };
    }
}
