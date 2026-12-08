<?php

namespace App\Filament\Resources\Billing\Invoices\Pages;

use App\Auth\Permission;
use App\Filament\Actions\SavedFilterActions;
use App\Filament\Resources\Billing\Exports\InvoiceExporter;
use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SavedFilterActions::make('billing.invoices'),
            ExportAction::make()->exporter(InvoiceExporter::class)->formats([ExportFormat::Csv])->authorize(Permission::InvoicesExport),
        ];
    }
}
