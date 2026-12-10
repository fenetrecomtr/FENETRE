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

    /**
     * IPv4'ün son sekizlisi, IPv6'nın son dört grubu `x` ile gizlenir. Kısaltılmış (`::`) IPv6 önce tam sekiz gruba
     * açılır; IPv4-mapped adres (`::ffff:a.b.c.d`) gömülü IPv4 kuralıyla maskelenir. Tanınmayan değer tümüyle `x` olur.
     */
    public static function maskIp(string $ip): string
    {
        $packed = filter_var($ip, FILTER_VALIDATE_IP) === false ? false : inet_pton($ip);

        if ($packed === false) {
            return 'x';
        }

        if (strlen($packed) === 4) {
            return preg_replace('/\.\d+$/', '.x', $ip) ?? 'x';
        }

        $groups = str_split(bin2hex($packed), 4);

        // ::ffff:0:0/96 aralığı: son 32 bit gömülü IPv4 adresidir.
        if (str_starts_with(bin2hex($packed), '00000000000000000000ffff')) {
            return preg_replace('/\.\d+$/', '.x', inet_ntop(substr($packed, 12)) ?: '') ?: 'x';
        }

        return implode(':', [...array_map(fn (string $group): string => ltrim($group, '0') ?: '0', array_slice($groups, 0, 4)), 'x', 'x', 'x', 'x']);
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        TransferAudit::exported('license_check_log', $export);

        $body = trans_choice('transfers.export_done', $export->successful_rows, ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('transfers.export_failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
