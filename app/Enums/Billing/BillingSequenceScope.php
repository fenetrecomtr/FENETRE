<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Ardışık numara kapsamı. */
enum BillingSequenceScope: string implements HasLabel
{
    use HasLangLabel;

    case Invoice = 'invoice';
    case CreditNote = 'credit_note';
    case Order = 'order';
    case LedgerAdjustment = 'ledger_adjustment';
}
