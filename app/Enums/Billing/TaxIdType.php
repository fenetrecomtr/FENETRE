<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Alıcının vergi numarası türü. */
enum TaxIdType: string implements HasLabel
{
    use HasLangLabel;

    case TrVkn = 'tr_vkn';
    case TrTckn = 'tr_tckn';
    case EuVat = 'eu_vat';
    case Other = 'other';
    case None = 'none';
}
