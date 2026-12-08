<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Sipariş/abonelik kaleminin türü. */
enum ItemKind: string implements HasLabel
{
    use HasLangLabel;

    case Plan = 'plan';
    case Module = 'module';
}
