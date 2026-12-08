<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Cari defter hesabı. */
enum LedgerAccount: string implements HasLabel
{
    use HasLangLabel;

    case Receivable = 'receivable';
    case CustomerCredit = 'customer_credit';
}
