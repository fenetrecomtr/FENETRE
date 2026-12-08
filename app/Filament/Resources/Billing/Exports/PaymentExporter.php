<?php

namespace App\Filament\Resources\Billing\Exports;

use App\Models\Billing\Payment;
use Filament\Actions\Exports\ExportColumn;

/** Ödemeleri dışa aktarır (kart verisi yok: yalnız marka ve son 4 hane). */
class PaymentExporter extends BillingExporter
{
    protected static ?string $model = Payment::class;

    protected static function auditName(): string
    {
        return 'payments';
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('public_id')->label(__('billing_panel.fields.reference')),
            ExportColumn::make('order.number')->label(__('billing_panel.fields.order'))->preventFormulaInjection(),
            ExportColumn::make('customer.name')->label(__('billing_panel.fields.customer'))->preventFormulaInjection(),
            ExportColumn::make('status')->label(__('billing_panel.fields.status'))->state(fn (Payment $record): string => $record->status->value),
            ExportColumn::make('gateway')->label(__('billing_panel.fields.gateway'))->state(fn (Payment $record): string => $record->gateway->value),
            ExportColumn::make('amount')->label(__('billing_panel.fields.amount')),
            ExportColumn::make('currency')->label(__('billing_panel.fields.currency'))->state(fn (Payment $record): string => $record->currency->value),
            ExportColumn::make('card_brand')->label(__('billing_panel.fields.card_brand'))->preventFormulaInjection(),
            ExportColumn::make('card_last4')->label(__('billing_panel.fields.card_last4')),
            ExportColumn::make('paid_at')->label(__('billing_panel.fields.paid_at')),
        ];
    }
}
