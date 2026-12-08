<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Belge serisi: fatura veya kredi notu. */
enum InvoiceSeries: string implements HasLabel
{
    use HasLangLabel;

    case Invoice = 'invoice';
    case CreditNote = 'credit_note';
}
