<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Kupon indirim türü. */
enum CouponType: string implements HasLabel
{
    use HasLangLabel;

    case Percent = 'percent';
    case Fixed = 'fixed';
}
