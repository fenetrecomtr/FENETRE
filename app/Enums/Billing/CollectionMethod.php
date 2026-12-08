<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Abonelik bedelinin tahsil yöntemi. */
enum CollectionMethod: string implements HasLabel
{
    use HasLangLabel;

    case ChargeAutomatically = 'charge_automatically';
    case SendInvoice = 'send_invoice';
}
