<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Vergi kararının satışı engelleme nedeni. */
enum TaxBlockReason: string implements HasLabel
{
    use HasLangLabel;

    case VatNumberRequired = 'vat_number_required';
    case VatNotVerified = 'vat_not_verified';
    case VatVerificationUnavailable = 'vat_verification_unavailable';
    case IndividualNotSupported = 'individual_not_supported';
    case RateMissing = 'rate_missing';
    case DomesticSalesDisabled = 'domestic_sales_disabled';
    case OssDisabled = 'oss_disabled';
}
