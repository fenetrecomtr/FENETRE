<?php

namespace App\Filament\Resources\Comms\Messages;

use App\Models\Comms\OutboundMessage;
use App\Support\Activity\TransferAudit;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/**
 * Gönderim günlüğünü CSV olarak dışa aktarır. Alıcı adresi MASKELİ yazılır (tam adres dışa aktarılmaz); gövde ve
 * hata ayrıntısı dahil değildir. Dışa aktarma denetim kaydına (`message_log_exported`) yazılır.
 */
class OutboundMessageExporter extends Exporter
{
    protected static ?string $model = OutboundMessage::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')->label(__('comms_panel.messages.fields.created_at')),
            ExportColumn::make('channel')->label(__('comms_panel.messages.fields.channel'))->state(fn (OutboundMessage $record): string => $record->channel->value),
            ExportColumn::make('event')->label(__('comms_panel.messages.fields.event'))->preventFormulaInjection(),
            ExportColumn::make('recipient')->label(__('comms_panel.messages.fields.recipient'))
                ->state(fn (OutboundMessage $record): string => $record->maskedRecipient())
                ->preventFormulaInjection(),
            ExportColumn::make('status')->label(__('comms_panel.messages.fields.status'))->state(fn (OutboundMessage $record): string => $record->status->value),
            ExportColumn::make('category')->label(__('comms_panel.messages.fields.category'))->state(fn (OutboundMessage $record): string => $record->category->value),
            ExportColumn::make('driver')->label(__('comms_panel.messages.fields.driver'))->preventFormulaInjection(),
            ExportColumn::make('attempts')->label(__('comms_panel.messages.fields.attempts')),
            ExportColumn::make('is_test')->label(__('comms_panel.messages.fields.is_test'))->state(fn (OutboundMessage $record): string => $record->is_test ? '1' : '0'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        // Filament bu yöntemi iş tamamlandığında bir kez çağırır; denetim kaydı için tek güvenilir kanca budur.
        TransferAudit::exported('message_log', $export);

        $body = trans_choice('transfers.export_done', $export->successful_rows, ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('transfers.export_failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
