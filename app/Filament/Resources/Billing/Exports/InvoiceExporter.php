<?php

namespace App\Filament\Resources\Billing\Exports;

use App\Models\Billing\Invoice;
use Filament\Actions\Exports\ExportColumn;

/** Fatura ve kredi notlarını dışa aktarır. */
class InvoiceExporter extends BillingExporter
{
    protected static ?string $model = Invoice::class;

    protected static function auditName(): string
    {
        return 'invoices';
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('number')->label(__('billing_panel.fields.number'))->preventFormulaInjection(),
            ExportColumn::make('series')->label(__('billing_panel.fields.series'))->state(fn (Invoice $record): string => $record->series->value),
            ExportColumn::make('status')->label(__('billing_panel.fields.status'))->state(fn (Invoice $record): string => $record->status->value),
            ExportColumn::make('bill_name')->label(__('billing_panel.fields.bill_name'))->preventFormulaInjection(),
            ExportColumn::make('bill_tax_id')->label(__('billing_panel.fields.tax_id'))->preventFormulaInjection(),
            ExportColumn::make('subtotal')->label(__('billing_panel.fields.subtotal')),
            ExportColumn::make('tax_total')->label(__('billing_panel.fields.tax_total')),
            ExportColumn::make('total')->label(__('billing_panel.fields.total')),
            ExportColumn::make('currency')->label(__('billing_panel.fields.currency'))->state(fn (Invoice $record): string => $record->currency->value),
            ExportColumn::make('e_document_status')->label(__('billing_panel.fields.e_document_status'))->state(fn (Invoice $record): string => $record->e_document_status->value),
            ExportColumn::make('issued_at')->label(__('billing_panel.fields.issued_at')),
        ];
    }
}
