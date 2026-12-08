<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Abonelik iptal nedeni. */
enum CancelReason: string implements HasLabel
{
    use HasLangLabel;

    case CustomerRequest = 'customer_request';
    case NonPayment = 'non_payment';
    case Refund = 'refund';
    case Chargeback = 'chargeback';
    case Admin = 'admin';
    case TrialEnded = 'trial_ended';
}
