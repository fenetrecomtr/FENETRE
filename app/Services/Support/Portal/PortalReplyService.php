<?php

namespace App\Services\Support\Portal;

use App\Enums\Support\TicketChannel;
use App\Enums\Support\TicketStatus;
use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Services\Support\Data\MessageData;
use App\Services\Support\Exceptions\InvalidTicketTransition;
use App\Services\Support\TicketService;
use Illuminate\Http\UploadedFile;

/** Müşterinin portaldan verdiği yanıt ve "çözüldü" işareti; yazma işi `TicketService`'e devredilir. */
class PortalReplyService
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly PortalAttachmentStore $attachments,
    ) {}

    /** Kapalı, birleştirilmiş, spam veya silinmiş talebe yanıt verilemez (portal salt-okunur olur). */
    public function canReply(Ticket $ticket): bool
    {
        return ! $ticket->is_spam && ! in_array($ticket->status, [TicketStatus::Closed, TicketStatus::Merged], true);
    }

    public function canMarkResolved(Ticket $ticket): bool
    {
        return $this->canReply($ticket) && $ticket->status->canTransitionTo(TicketStatus::Resolved);
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return array{message: SupportMessage, rejected: list<array{name: string, reason: string}>}
     */
    public function reply(Ticket $ticket, string $body, array $files = []): array
    {
        $message = $this->tickets->receiveCustomerMessage($ticket, new MessageData(
            body: $body,
            channel: TicketChannel::WebForm,
            authorName: $ticket->requester_name,
            authorEmail: $ticket->requester_email,
        ));

        return ['message' => $message, 'rejected' => $files === [] ? [] : $this->attachments->store($message, $files)];
    }

    /** Müşteri talebi çözüldü işaretler; geçiş uygun değilse false. */
    public function markResolved(Ticket $ticket): bool
    {
        if (! $this->canMarkResolved($ticket)) {
            return false;
        }

        try {
            $this->tickets->resolve($ticket);
        } catch (InvalidTicketTransition) {
            return false;
        }

        return true;
    }
}
