<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Abonelik hatırlatma türü. */
enum ReminderKind: string implements HasLabel
{
    use HasLangLabel;

    case RenewalUpcoming = 'renewal_upcoming';
    case PaymentFailed = 'payment_failed';
    case FinalNotice = 'final_notice';
    case TrialEnding = 'trial_ending';
    case Suspended = 'suspended';
    case CardExpiring = 'card_expiring';
}
