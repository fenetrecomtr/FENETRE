<?php

namespace App\Services\Support\Inbound;

use App\Models\Support\SupportMessage;
use App\Models\Support\Ticket;
use App\Models\Support\TicketFollower;

/**
 * Gelen iletiyi mevcut bir talebe bağlar. Sıra: `In-Reply-To` / `References` ile bilinen ileti kimliği (en güvenilir),
 * sonra konu başlığındaki talep numarası jetonu (`[#TKT-2026-000123]`). Her iki yolda da gönderen talebin istekçisi veya
 * e-posta izleyicisi değilse eşleşme KABUL EDİLMEZ: üçüncü kişi bilinen bir talebe ileti enjekte edemez. Konu jetonu yolu
 * ayrıca hizalı kimlik doğrulaması ister (`support.inbound.require_authentication_for_subject_token`).
 */
class ThreadMatcher
{
    public function match(InboundMessage $message): ThreadMatch
    {
        $unverified = null;
        $authentication = $message->authentication();
        $authenticated = $authentication->alignedWith($message->fromEmail);
        $requireForSubject = (bool) config('support.inbound.require_authentication_for_subject_token', true);

        foreach ($this->candidates($message) as [$ticket, $bySubject]) {
            // İleti kimliği gizli ve tahmin edilemezdir; talep numarası ise sıralıdır, bu yüzden numara yoluyla eşleşme
            // gönderenin hizalı kimlik doğrulamasını gerektirir (aksi halde sahte `From` ile ileti enjekte edilirdi).
            $trusted = ! $authentication->failed() && (! $bySubject || ! $requireForSubject || $authenticated);

            if ($trusted && $this->senderBelongs($ticket, $message->fromEmail)) {
                return new ThreadMatch($ticket);
            }

            $unverified ??= $ticket->ticket_no;
        }

        return new ThreadMatch(null, $unverified);
    }

    /** @return iterable<array{0: Ticket, 1: bool}> Eşleşen talep ve konu jetonuyla bulunup bulunmadığı. */
    private function candidates(InboundMessage $message): iterable
    {
        $ids = array_values(array_filter([$message->inReplyTo, ...array_reverse($message->references)]));

        if ($ids !== []) {
            $wanted = array_values(array_unique([...$ids, ...array_map(fn (string $id): string => '<'.$id.'>', $ids)]));

            $rows = SupportMessage::query()->whereIn('email_message_id', $wanted)->pluck('ticket_id', 'email_message_id');

            // `In-Reply-To` önce, sonra en yeni `References` (dizi ters çevrildi).
            foreach ($ids as $id) {
                $ticketId = $rows[$id] ?? $rows['<'.$id.'>'] ?? null;

                if ($ticketId !== null && ($ticket = Ticket::query()->whereKey($ticketId)->first()) !== null) {
                    yield [$ticket, false];
                }
            }
        }

        $number = $this->subjectToken($message->subject);

        if ($number !== null && ($ticket = Ticket::query()->where('ticket_no', $number)->first()) !== null) {
            yield [$ticket, true];
        }
    }

    /** Konudaki `[#PREFIX-YYYY-NNNNNN]` jetonu; önek yapılandırmadan gelir. */
    private function subjectToken(string $subject): ?string
    {
        $prefix = preg_quote((string) config('support.ticket_prefix'), '/');

        return preg_match('/\[#?('.$prefix.'-\d{4}-\d{6})\]/i', $subject, $matches) === 1 ? strtoupper($matches[1]) : null;
    }

    private function senderBelongs(Ticket $ticket, string $email): bool
    {
        if (strcasecmp($ticket->requester_email, $email) === 0) {
            return true;
        }

        return TicketFollower::query()->where('ticket_id', $ticket->getKey())->where('email', $email)->exists();
    }
}
