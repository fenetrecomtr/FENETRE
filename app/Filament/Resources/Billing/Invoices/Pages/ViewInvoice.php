<?php

namespace App\Filament\Resources\Billing\Invoices\Pages;

use App\Filament\Resources\Billing\Invoices\Actions\InvoiceActions;
use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            InvoiceActions::print(),
            InvoiceActions::linkLegalDocument(),
            InvoiceActions::creditNote(),
            InvoiceActions::void(),
        ];
    }
}
