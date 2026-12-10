<?php

namespace App\Filament\Exports;

use App\Models\Customer;
use App\Support\Activity\TransferAudit;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/** Müşteri listesini CSV/XLSX olarak dışa aktarır. */
class CustomerExporter extends Exporter
{
    protected static ?string $model = Customer::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('public_id')->label(__('customers.fields.public_id'))->preventFormulaInjection(),
            ExportColumn::make('name')->label(__('customers.fields.name'))->preventFormulaInjection(),
            ExportColumn::make('type')->label(__('customers.fields.type'))
                ->state(fn (Customer $record): string => $record->type->value),
            ExportColumn::make('email')->label(__('customers.fields.email'))->preventFormulaInjection(),
            ExportColumn::make('phone')->label(__('customers.fields.phone'))->preventFormulaInjection(),
            ExportColumn::make('country_code')->label(__('customers.fields.country')),
            ExportColumn::make('city')->label(__('customers.fields.city'))->preventFormulaInjection(),
            ExportColumn::make('status')->label(__('customers.fields.status'))
                ->state(fn (Customer $record): string => $record->status->value),
            ExportColumn::make('created_at')->label(__('customers.fields.created_at')),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        // Filament bu yöntemi iş tamamlandığında bir kez çağırır; denetim kaydı için tek güvenilir kanca budur.
        TransferAudit::exported('customers', $export);

        $body = trans_choice('transfers.export_done', $export->successful_rows, ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('transfers.export_failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
