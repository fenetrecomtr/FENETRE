<?php

namespace App\Services\Comms;

use App\Enums\Comms\NotificationCategory;
use App\Models\Comms\InboundEvent;
use App\Models\Comms\OutboundMessage;

/**
 * Gönderim günlüğü saklama kuralı: gövde (varsayılan 90 gün) yalnız boşaltılır, satırın üst verisi (400 gün; güvenlik
 * kategorisi 730 gün) sonra silinir. Toplu sorgu kullanır; model koruması (tek kayıt silme/güncelleme yasağı) bilerek dışarıda kalır.
 */
class MessagePruner
{
    /** Gelen sağlayıcı olaylarının saklama süresi (gün). */
    private const INBOUND_DAYS = 90;

    /** @return array{bodies_purged: int, messages_deleted: int, inbound_deleted: int} */
    public function prune(): array
    {
        $bodies = OutboundMessage::query()
            ->whereNull('body_purged_at')
            ->where('created_at', '<', now()->subDays((int) config('comms.retention.body_days')))
            ->update(['subject' => null, 'body_html' => null, 'body_text' => null, 'body_purged_at' => now()]);

        $security = NotificationCategory::Security->value;

        $messages = OutboundMessage::query()
            ->where(fn ($query) => $query
                ->where(fn ($q) => $q->where('category', '!=', $security)->where('created_at', '<', now()->subDays((int) config('comms.retention.meta_days'))))
                ->orWhere(fn ($q) => $q->where('category', $security)->where('created_at', '<', now()->subDays((int) config('comms.retention.security_days')))))
            ->delete();

        $inbound = InboundEvent::query()->where('received_at', '<', now()->subDays(self::INBOUND_DAYS))->delete();

        return ['bodies_purged' => $bodies, 'messages_deleted' => $messages, 'inbound_deleted' => $inbound];
    }
}
