<?php

namespace App\Filament\Resources\Monitoring\Exports;

use App\Models\Monitoring\InstallationMonitor;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/** İzleyici durum raporunu CSV/XLSX olarak dışa aktarır (`monitoring.export`). */
class MonitorExporter extends Exporter
{
    protected static ?string $model = InstallationMonitor::class;

    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with(['installation.customer']);
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('public_id')->label(__('monitoring_panel.fields.public_id')),
            ExportColumn::make('installation.label')->label(__('monitoring_panel.fields.installation'))->preventFormulaInjection(),
            ExportColumn::make('installation.customer.name')->label(__('monitoring_panel.fields.customer'))->preventFormulaInjection(),
            ExportColumn::make('installation.domain')->label(__('monitoring_panel.fields.domain'))->preventFormulaInjection(),
            ExportColumn::make('state')->label(__('monitoring_panel.fields.state'))
                ->state(fn (InstallationMonitor $record): string => $record->state->value),
            ExportColumn::make('state_since')->label(__('monitoring_panel.fields.state_since')),
            ExportColumn::make('last_probe_at')->label(__('monitoring_panel.fields.last_probe_at')),
            ExportColumn::make('last_passive_at')->label(__('monitoring_panel.fields.last_passive_at')),
            ExportColumn::make('last_latency_ms')->label(__('monitoring_panel.fields.last_latency_ms')),
            ExportColumn::make('reported_version')->label(__('monitoring_panel.fields.version'))->preventFormulaInjection(),
            ExportColumn::make('tls_expires_at')->label(__('monitoring_panel.fields.tls_expires_at')),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = trans_choice('monitoring_panel.export.done', $export->successful_rows, ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('monitoring_panel.export.failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
