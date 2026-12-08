<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Siparişe uygulanan vergi muamelesi. */
enum TaxTreatment: string implements HasLabel
{
    use HasLangLabel;

    case DomesticVat = 'domestic_vat';
    case ReverseCharge = 'reverse_charge';
    case OssDestination = 'oss_destination';
    case ExportExempt = 'export_exempt';
}
