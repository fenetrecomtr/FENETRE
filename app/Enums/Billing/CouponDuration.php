<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Kuponun kaç dönem uygulanacağı. */
enum CouponDuration: string implements HasLabel
{
    use HasLangLabel;

    case Once = 'once';
    case Repeating = 'repeating';
    case Forever = 'forever';
}
