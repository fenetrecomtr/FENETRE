<?php

namespace App\Services\Comms\Drivers;

use App\Models\Comms\InboundEvent;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Sağlayıcıdan gelen olayların idempotens defteri (`comms_inbound_events`). Aynı (kaynak, olay kimliği) ikilisi
 * tamamlandıktan sonra ikinci kez talep edilemez: sonrakiler "yinelenen" sayılır (yarıda kalmış "pending" kayıt yeniden alınabilir). Ham gövde değil yalnız özeti saklanır.
 */
class InboundEventLedger
{
    public const PROCESSED = 'processed';

    public const IGNORED = 'ignored';

    /** Olayı talep eder; daha önce talep edilmişse null (yinelenen), değilse defter satırı döner. */
    public function claim(string $source, string $eventId, string $payload): ?InboundEvent
    {
        try {
            return InboundEvent::query()->create([
                'source' => $source,
                'provider_event_id' => mb_substr($eventId, 0, 150),
                'payload_hash' => hash('sha256', $payload),
                'received_at' => now(),
                'result' => 'pending',
            ]);
        } catch (UniqueConstraintViolationException) {
            // İlk işleme yarıda kesildiyse (kuyruk yeniden denemesi) satır "pending" kalır: olay kaybolmasın diye yeniden alınır.
            return InboundEvent::query()
                ->where('source', $source)
                ->where('provider_event_id', mb_substr($eventId, 0, 150))
                ->where('result', 'pending')
                ->first();
        }
    }

    public function complete(InboundEvent $event, string $result): void
    {
        $event->update(['result' => $result, 'processed_at' => now()]);
    }
}
