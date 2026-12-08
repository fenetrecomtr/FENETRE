<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Ödemenin başlatılış biçimi. */
enum PaymentKind: string implements HasLabel
{
    use HasLangLabel;

    case Checkout = 'checkout';
    case RenewalAuto = 'renewal_auto';
    case Retry = 'retry';
    case Link = 'link';
    case Manual = 'manual';
}
