<?php

namespace App\Services\Billing\Fulfillment;

use App\Enums\Billing\ItemKind;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\Billing\Order;
use App\Models\LicenseModuleRequest;

/**
 * ERP modül talebini ödeme siparişine bağlar: tahsilat linki üretilince talep `in_progress` olur ve siparişle ilişkilenir;
 * sipariş karşılanınca talep `granted` olur ve notu "ödeme ile karşılandı" yazılır.
 */
final class ModuleRequestLinker
{
    /** Açık talebi siparişe bağlar (tahsilat linki gönderildiğinde). */
    public function attach(LicenseModuleRequest $request, Order $order): void
    {
        if (! $request->isOpen()) {
            return;
        }

        $request->forceFill(['order_id' => $order->id, 'status' => ModuleRequestStatus::InProgress])->save();
        $order->forceFill(['module_request_id' => $request->id])->save();
    }

    /** Karşılanan siparişin modülleri için açık talepleri `granted` yapar; kapatılan talep sayısını döndürür. */
    public function grant(Order $order, int $licenseId): int
    {
        $moduleIds = $order->items->where('kind', ItemKind::Module)->pluck('module_id')->filter()->all();

        if ($moduleIds === []) {
            return 0;
        }

        $closed = 0;

        LicenseModuleRequest::query()->where('license_id', $licenseId)->whereIn('module_id', $moduleIds)
            ->whereIn('status', [ModuleRequestStatus::Open->value, ModuleRequestStatus::InProgress->value])
            ->get()
            ->each(function (LicenseModuleRequest $request) use ($order, &$closed): void {
                $request->forceFill([
                    'status' => ModuleRequestStatus::Granted,
                    'order_id' => $order->id,
                    'handled_at' => now(),
                    'handling_note' => 'paid_by_order:'.$order->number,
                ])->save();
                $closed++;
            });

        return $closed;
    }
}
