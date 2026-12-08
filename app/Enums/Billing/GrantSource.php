<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Lisans/modül yetkisinin kaynağı. */
enum GrantSource: string implements HasLabel
{
    use HasLangLabel;

    case Manual = 'manual';
    case Purchase = 'purchase';
    case Trial = 'trial';
    case Goodwill = 'goodwill';
    case Plan = 'plan';
}
