<?php

namespace App\Services\Webhooks;

use App\Models\Api\WebhookDelivery;
use App\Services\Api\ApiOptions;

/** Teslimat yükleri kişisel veri içerebilir: saklama süresi dolunca yük boşaltılır, teslimat izi (durum, süre, hata) kalır. */
class WebhookRetention
{
    /** @return int Yükü boşaltılan teslimat sayısı. */
    public function scrubPayloads(): int
    {
        return WebhookDelivery::query()
            ->whereNotNull('payload')
            ->where('created_at', '<', now()->subDays(ApiOptions::webhookPayloadRetentionDays()))
            ->update(['payload' => null]);
    }
}
