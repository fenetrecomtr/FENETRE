<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Siparişin geldiği kanal. */
enum OrderSource: string implements HasLabel
{
    use HasLangLabel;

    case Checkout = 'checkout';
    case Admin = 'admin';
    case Renewal = 'renewal';
    case ModuleRequest = 'module_request';
}
