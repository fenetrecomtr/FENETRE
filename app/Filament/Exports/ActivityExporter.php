<?php

namespace App\Filament\Exports;

use App\Support\Activity\TransferAudit;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;
use Spatie\Activitylog\Models\Activity;

/**
 * Etkinlik günlüğünü CSV olarak dışa aktarır. Günlük kayıtları yazılırken zaten sır alanlarından arındırılır ve
 * kişisel alanlar maskelenir; dışa aktarma ayrıca yalnızca değişen ALAN ADLARINI (değer değil) içerir.
 */
class ActivityExporter extends Exporter
{
    protected static ?string $model = Activity::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')->label(__('activity.fields.created_at')),
            ExportColumn::make('log_name')->label(__('activity.fields.log_name'))->preventFormulaInjection(),
            ExportColumn::make('event')->label(__('activity.fields.event'))->preventFormulaInjection(),
            ExportColumn::make('description')->label(__('activity.fields.description'))->preventFormulaInjection(),
            ExportColumn::make('subject_type')->label(__('activity.fields.subject_type'))->preventFormulaInjection(),
            ExportColumn::make('subject_id')->label(__('activity.fields.subject_id')),
            ExportColumn::make('causer.name')->label(__('activity.fields.causer'))->preventFormulaInjection(),
            ExportColumn::make('ip')->label(__('activity.fields.ip'))
                ->state(fn (Activity $record): ?string => $record->getProperty('ip'))
                ->preventFormulaInjection(),
            ExportColumn::make('changed_fields')->label(__('activity.fields.changed_fields'))
                ->state(fn (Activity $record): string => collect(array_keys($record->attribute_changes['attributes'] ?? $record->attribute_changes['old'] ?? []))->implode(', '))
                ->preventFormulaInjection(),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        // Filament bu yöntemi iş tamamlandığında bir kez çağırır; denetim kaydı için tek güvenilir kanca budur.
        TransferAudit::exported('activity_log', $export);

        $body = trans_choice('transfers.export_done', $export->successful_rows, ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('transfers.export_failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
