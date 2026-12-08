<?php

namespace App\Filament\Resources\Billing\Exports;

use App\Models\Billing\LedgerEntry;
use Filament\Actions\Exports\ExportColumn;

/** Cari defter satırlarını dışa aktarır. */
class LedgerEntryExporter extends BillingExporter
{
    protected static ?string $model = LedgerEntry::class;

    protected static function auditName(): string
    {
        return 'ledger';
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('occurred_at')->label(__('billing_panel.fields.occurred_at')),
            ExportColumn::make('customer.name')->label(__('billing_panel.fields.customer'))->preventFormulaInjection(),
            ExportColumn::make('entry_type')->label(__('billing_panel.fields.type'))->state(fn (LedgerEntry $record): string => $record->entry_type->value),
            ExportColumn::make('account')->label(__('billing_panel.fields.account'))->state(fn (LedgerEntry $record): string => $record->account->value),
            ExportColumn::make('direction')->label(__('billing_panel.fields.direction'))->state(fn (LedgerEntry $record): string => $record->direction->value),
            ExportColumn::make('amount')->label(__('billing_panel.fields.amount')),
            ExportColumn::make('currency')->label(__('billing_panel.fields.currency'))->state(fn (LedgerEntry $record): string => $record->currency->value),
            ExportColumn::make('memo')->label(__('billing_panel.fields.memo'))->preventFormulaInjection(),
        ];
    }
}
