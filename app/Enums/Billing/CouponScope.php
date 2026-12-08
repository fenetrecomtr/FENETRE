<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Kuponun uygulandığı kalemler. */
enum CouponScope: string implements HasLabel
{
    use HasLangLabel;

    case Order = 'order';
    case Plans = 'plans';
    case Modules = 'modules';
    case Specific = 'specific';
}
