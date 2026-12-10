<?php

namespace App\Filament\Resources\Billing\Exports;

use App\Support\Activity\TransferAudit;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/**
 * Faturalama dışa aktarmalarının ortak tamamlanma davranışı: denetim kaydı + özet bildirimi.
 * Sütunlarda anahtar, belirteç veya kart verisi bulunmaz; tutarlar ham ondalık metin olarak yazılır (tablo ve Excel uyumu).
 */
abstract class BillingExporter extends Exporter
{
    /** Denetim kaydında kullanılan ad (`{ad}_exported`). */
    abstract protected static function auditName(): string;

    public static function getCompletedNotificationBody(Export $export): string
    {
        // Filament bu yöntemi iş tamamlandığında bir kez çağırır; denetim kaydı için tek güvenilir kanca budur.
        TransferAudit::exported(static::auditName(), $export);

        $body = trans_choice('transfers.export_done', $export->successful_rows, ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('transfers.export_failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
