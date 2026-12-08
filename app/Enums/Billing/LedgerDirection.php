<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Defter satırı yönü. */
enum LedgerDirection: string implements HasLabel
{
    use HasLangLabel;

    case Debit = 'debit';
    case Credit = 'credit';
}
