<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Kuponun uygulanamama nedeni. */
enum CouponRejection: string implements HasLabel
{
    use HasLangLabel;

    case NotFound = 'not_found';
    case Inactive = 'inactive';
    case NotStarted = 'not_started';
    case Expired = 'expired';
    case MaxRedemptions = 'max_redemptions';
    case MaxPerCustomer = 'max_per_customer';
    case FirstOrderOnly = 'first_order_only';
    case CurrencyNotSupported = 'currency_not_supported';
    case NotApplicable = 'not_applicable';
}
