<?php

namespace App\Filament\Resources\Billing\Exports;

use App\Models\Billing\Order;
use Filament\Actions\Exports\ExportColumn;

/** Siparişleri dışa aktarır. */
class OrderExporter extends BillingExporter
{
    protected static ?string $model = Order::class;

    protected static function auditName(): string
    {
        return 'orders';
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('number')->label(__('billing_panel.fields.number'))->preventFormulaInjection(),
            ExportColumn::make('customer.name')->label(__('billing_panel.fields.customer'))->preventFormulaInjection(),
            ExportColumn::make('type')->label(__('billing_panel.fields.type'))->state(fn (Order $record): string => $record->type->value),
            ExportColumn::make('status')->label(__('billing_panel.fields.status'))->state(fn (Order $record): string => $record->status->value),
            ExportColumn::make('subtotal')->label(__('billing_panel.fields.subtotal')),
            ExportColumn::make('discount_total')->label(__('billing_panel.fields.discount_total')),
            ExportColumn::make('tax_total')->label(__('billing_panel.fields.tax_total')),
            ExportColumn::make('total')->label(__('billing_panel.fields.total')),
            ExportColumn::make('currency')->label(__('billing_panel.fields.currency'))->state(fn (Order $record): string => $record->currency->value),
            ExportColumn::make('placed_at')->label(__('billing_panel.fields.placed_at')),
            ExportColumn::make('paid_at')->label(__('billing_panel.fields.paid_at')),
        ];
    }
}
