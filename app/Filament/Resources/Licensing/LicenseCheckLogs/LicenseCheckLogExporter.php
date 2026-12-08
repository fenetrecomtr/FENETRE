<?php

namespace App\Filament\Resources\Licensing\LicenseCheckLogs;

use App\Models\LicenseCheckLog;
use App\Support\Activity\TransferAudit;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/**
 * Lisans istek günlüğünü CSV olarak dışa aktarır. Ham anahtar zaten günlükte yoktur; anahtar özeti de dışa AKTARILMAZ
 * (yalnız ipucu) ve IP adresinin son bölümü maskelenir (KVKK). Dışa aktarma denetim kaydına (`license_check_log_exported`) yazılır.
 */
class LicenseCheckLogExporter extends Exporter
{
    protected static ?string $model = LicenseCheckLog::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')->label(__('license_panel.fields.time')),
            ExportColumn::make('endpoint')->label(__('license_panel.fields.endpoint'))->state(fn (LicenseCheckLog $record): string => $record->endpoint->value),
            ExportColumn::make('outcome')->label(__('license_panel.fields.outcome'))->state(fn (LicenseCheckLog $record): string => $record->outcome->value),
            ExportColumn::make('license.key_hint')->label(__('license_panel.fields.key_hint'))->preventFormulaInjection(),
            ExportColumn::make('domain')->label(__('license_panel.fields.domain'))->preventFormulaInjection(),
            ExportColumn::make('ip')->label(__('license_panel.fields.ip'))->state(fn (LicenseCheckLog $record): string => self::maskIp($record->ip)),
            ExportColumn::make('client_version')->label(__('license_panel.fields.client_version'))->preventFormulaInjection(),
            ExportColumn::make('http_status')->label(__('license_panel.fields.http_status')),
            ExportColumn::make('duration_ms')->label(__('license_panel.fields.duration_ms')),
            ExportColumn::make('request_id')->label(__('license_panel.fields.request_id')),
        ];
    }

    /** IPv4'ün son sekizlisi, IPv6'nın son dört grubu `x` ile gizlenir. */
    public static function maskIp(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return preg_replace('/\.\d+$/', '.x', $ip);
        }

        return preg_replace('/(:[0-9a-f]*){4}$/i', ':x:x:x:x', $ip) ?? 'x';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        TransferAudit::exported('license_check_log', $export);

        $body = __('transfers.export_done', ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.__('transfers.export_failed', ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
