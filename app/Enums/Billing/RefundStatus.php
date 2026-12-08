<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** İade durumu. */
enum RefundStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Succeeded => 'success',
            self::Failed => 'danger',
        };
    }
}
