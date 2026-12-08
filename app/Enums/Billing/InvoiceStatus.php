<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Fatura durumu; kesilmiş (`issued`) fatura değiştirilemez. */
enum InvoiceStatus: string implements HasColor, HasLabel
{
    use HasLangLabel;

    case Draft = 'draft';
    case Issued = 'issued';
    case Paid = 'paid';
    case Void = 'void';

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Issued => 'warning',
            self::Paid => 'success',
            self::Void => 'gray',
        };
    }
}
