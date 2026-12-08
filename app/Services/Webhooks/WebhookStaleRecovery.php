<?php

namespace App\Services\Webhooks;

use App\Models\Api\WebhookDelivery;

/**
 * Kuyruktan kaybolan teslimatları yeniden kuyruğa alır. Gecikmeli yeniden deneme işi (kuyruk temizliği, işçi çökmesi,
 * başarısız iş) kaybolursa `retrying` teslimat kimse izlemediği için sonsuza dek beklerdi; benzer şekilde `pending`
 * teslimatın ilk işi hiç çalışmamış olabilir. Süresi bu eşikleri aşan kayıtlar için yeni bir iş açılır; alıcı
 * `X-Webhook-Id`/olay kimliğiyle tekilleştirdiğinden olası ikinci deneme zarar vermez.
 */
class WebhookStaleRecovery
{
    /** Yeniden denemesi bu kadar dakikadan fazla gecikmiş teslimat kayıp sayılır. */
    public const OVERDUE_MINUTES = 10;

    /** İlk işi bu kadar dakikadır çalışmamış `pending` teslimat kayıp sayılır. */
    public const PENDING_MINUTES = 15;

    /** @return int Yeniden kuyruğa alınan teslimat sayısı. */
    public function recover(): int
    {
        $stale = WebhookDelivery::query()
            ->where(function ($query): void {
                $query->where(fn ($retrying) => $retrying
                    ->where('status', WebhookDelivery::STATUS_RETRYING)
                    ->where('next_attempt_at', '<', now()->subMinutes(self::OVERDUE_MINUTES)))
                    ->orWhere(fn ($pending) => $pending
                        ->where('status', WebhookDelivery::STATUS_PENDING)
                        ->where('created_at', '<', now()->subMinutes(self::PENDING_MINUTES)));
            })
            ->limit(500)
            ->get();

        foreach ($stale as $delivery) {
            // Bir sonraki taramada aynı kayıt yeniden seçilmesin: bekleme zamanı şimdiye çekilir.
            $delivery->forceFill(['next_attempt_at' => now(), 'status' => WebhookDelivery::STATUS_RETRYING])->save();

            DeliverWebhookJob::dispatch($delivery->getKey())->onQueue(WebhookDispatcher::QUEUE);
        }

        return $stale->count();
    }
}
