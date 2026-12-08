<?php

namespace App\Services\Support\Portal;

use App\Enums\Support\DeflectionEvent;
use App\Models\Support\Deflection;
use App\Models\Support\Ticket;

/** Bilgi bankası öneri olaylarını (ekle-yalnız) yazar; kişisel veri tutulmaz. */
class DeflectionRecorder
{
    /** @param  list<int>  $entryIds */
    public function suggested(array $entryIds, string $locale): void
    {
        foreach ($entryIds as $entryId) {
            $this->record($entryId, DeflectionEvent::Suggested, $locale);
        }
    }

    public function record(int $entryId, DeflectionEvent $event, string $locale, ?Ticket $ticket = null): void
    {
        (new Deflection)->forceFill([
            'cms_entry_id' => $entryId,
            'ticket_id' => $ticket?->getKey(),
            'event' => $event,
            'locale' => mb_substr($locale, 0, 2),
            'created_at' => now(),
        ])->save();
    }

    /**
     * Öneri gösterildiği halde talep açıldı: gösterilen her makale için "yine de açıldı" olayı.
     *
     * @param  list<int>  $entryIds
     */
    public function ticketCreatedAnyway(array $entryIds, Ticket $ticket, string $locale): void
    {
        foreach (array_unique($entryIds) as $entryId) {
            $this->record($entryId, DeflectionEvent::TicketCreatedAnyway, $locale, $ticket);
        }
    }
}
