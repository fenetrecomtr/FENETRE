<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Defter satırını doğuran olay türü. */
enum LedgerEntryType: string implements HasLabel
{
    use HasLangLabel;

    case Invoice = 'invoice';
    case Payment = 'payment';
    case Refund = 'refund';
    case CreditNote = 'credit_note';
    case Chargeback = 'chargeback';
    case ChargebackReversal = 'chargeback_reversal';
    case CreditIssued = 'credit_issued';
    case CreditApplied = 'credit_applied';
    case Adjustment = 'adjustment';
}
