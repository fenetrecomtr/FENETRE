<?php

namespace App\Enums\Billing;

use App\Enums\Billing\Concerns\HasLangLabel;
use Filament\Support\Contracts\HasLabel;

/** Belgenin yasal niteliği. */
enum InvoiceLegalKind: string implements HasLabel
{
    use HasLangLabel;

    case InformationalReceipt = 'informational_receipt';
    case EArchive = 'e_archive';
    case EInvoice = 'e_invoice';
    case ExportInvoice = 'export_invoice';
    case ForeignInvoice = 'foreign_invoice';
}
