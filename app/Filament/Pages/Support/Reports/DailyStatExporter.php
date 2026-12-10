<?php

namespace App\Filament\Pages\Support\Reports;

use App\Models\Support\DailyStat;
use App\Models\Support\SupportQueue;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/** Günlük destek özetini CSV/XLSX olarak dışa aktarır (`support_reports.export`). */
class DailyStatExporter extends Exporter
{
    protected static ?string $model = DailyStat::class;

    public static function getColumns(): array
    {
        // Kuyruk adları ilk satırda bir kez okunur; her satır için tabloyu yeniden sorgulamamak için bellekte tutulur.
        $names = null;
        $queueNames = function () use (&$names): array {
            return $names ??= SupportQueue::query()->withTrashed()->get()->mapWithKeys(fn (SupportQueue $queue): array => [$queue->getKey() => (string) $queue->name])->all();
        };

        return [
            ExportColumn::make('date')->label(__('support_portal.reports.table.date'))->state(fn (DailyStat $record): string => Carbon::parse($record->date)->toDateString()),
            ExportColumn::make('queue')->label(__('support_portal.reports.table.queue'))->preventFormulaInjection()
                ->state(fn (DailyStat $record): string => $record->queue_id === null ? __('support_portal.reports.table.all_queues') : ($queueNames()[$record->queue_id] ?? '#'.$record->queue_id)),
            ExportColumn::make('created')->label(__('support_portal.reports.table.created')),
            ExportColumn::make('resolved')->label(__('support_portal.reports.table.resolved')),
            ExportColumn::make('reopened')->label(__('support_portal.reports.table.reopened')),
            ExportColumn::make('first_response_p50_seconds')->label(__('support_portal.reports.table.first_response_p50').self::suffix('unit_seconds')),
            ExportColumn::make('first_response_p90_seconds')->label(__('support_portal.reports.table.first_response_p90').self::suffix('unit_seconds')),
            ExportColumn::make('resolution_p50_seconds')->label(__('support_portal.reports.table.resolution_p50').self::suffix('unit_seconds')),
            ExportColumn::make('sla_first_met')->label(__('support_portal.reports.table.sla_first').self::suffix('suffix_met')),
            ExportColumn::make('sla_first_total')->label(__('support_portal.reports.table.sla_first').self::suffix('suffix_total')),
            ExportColumn::make('sla_resolution_met')->label(__('support_portal.reports.table.sla_resolution').self::suffix('suffix_met')),
            ExportColumn::make('sla_resolution_total')->label(__('support_portal.reports.table.sla_resolution').self::suffix('suffix_total')),
            ExportColumn::make('csat_sum')->label(__('support_portal.reports.table.csat_avg').self::suffix('suffix_sum')),
            ExportColumn::make('csat_count')->label(__('support_portal.reports.table.csat_avg').self::suffix('suffix_count')),
        ];
    }

    /** Sütun başlığına eklenen birim/açıklama eki, örn. " (sn)"; arayüz diline göre çevrilir. */
    private static function suffix(string $key): string
    {
        return ' ('.__("support_portal.reports.export.{$key}").')';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = trans_choice('support_portal.reports.export.done', $export->successful_rows, ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('support_portal.reports.export.failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
