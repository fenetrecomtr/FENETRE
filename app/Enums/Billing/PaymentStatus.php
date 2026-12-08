<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Ödeme durumu. */
enum PaymentStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Created = 'created';
    case RequiresAction = 'requires_action';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Disputed = 'disputed';

    public function getColor(): string
    {
        return match ($this) {
            self::Created => 'gray',
            self::RequiresAction => 'warning',
            self::Processing => 'info',
            self::Succeeded => 'success',
            self::Failed => 'danger',
            self::Cancelled => 'gray',
            self::PartiallyRefunded => 'warning',
            self::Refunded => 'danger',
            self::Disputed => 'danger',
        };
    }
}
