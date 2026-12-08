<?php

namespace App\Services\Support\Inbound;

use App\Enums\Support\MessageAuthorType;
use App\Enums\Support\MessageDirection;
use App\Enums\Support\MessageKind;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;

/**
 * Kanal hatlarının (e-posta, ERP) talebe düştüğü sistem kaynaklı iç notlar (ek reddi, tanılama, doğrulanamayan gönderen).
 * Not müşteriye gösterilmez ve bildirim doğurmaz; ileti sayacı tutarlı kalsın diye artırılır.
 */
class SystemNoteWriter
{
    public function write(Ticket $ticket, string $body): SupportMessage
    {
        $note = new SupportMessage;
        $note->forceFill([
            'ticket_id' => $ticket->getKey(),
            'kind' => MessageKind::Note,
            'direction' => MessageDirection::Internal,
            'author_type' => MessageAuthorType::System,
            'author_name' => __('support.system_author'),
            'channel' => $ticket->channel,
            'body_text' => $body,
        ])->save();

        Ticket::query()->whereKey($ticket->getKey())->increment('message_count');

        return $note;
    }
}
