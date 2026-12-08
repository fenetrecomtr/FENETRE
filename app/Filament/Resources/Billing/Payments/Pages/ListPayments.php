<?php

namespace App\Filament\Resources\Billing\Payments\Pages;

use App\Auth\Permission;
use App\Filament\Actions\SavedFilterActions;
use App\Filament\Resources\Billing\Exports\PaymentExporter;
use App\Filament\Resources\Billing\Payments\PaymentResource;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ListRecords;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SavedFilterActions::make('billing.payments'),
            ExportAction::make()->exporter(PaymentExporter::class)->formats([ExportFormat::Csv])->authorize(Permission::PaymentsExport),
        ];
    }
}
