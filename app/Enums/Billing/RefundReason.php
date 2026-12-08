<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** İade nedeni. */
enum RefundReason: string implements HasLabel
{
    use HasLangLabel;

    case CustomerRequest = 'customer_request';
    case Duplicate = 'duplicate';
    case ServiceIssue = 'service_issue';
    case Goodwill = 'goodwill';
    case Fraud = 'fraud';
    case Chargeback = 'chargeback';
    case CancelledOrderLatePayment = 'cancelled_order_late_payment';
}
