<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Kur kaynağı. */
enum ExchangeRateSource: string implements HasLabel
{
    use HasLangLabel;

    case Tcmb = 'tcmb';
    case Manual = 'manual';
}
