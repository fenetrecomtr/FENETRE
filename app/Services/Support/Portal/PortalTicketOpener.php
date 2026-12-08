<?php

namespace App\Services\Support\Portal;

use App\Enums\Support\TicketChannel;
use App\Models\Support\Ticket;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Exceptions\SenderBlocked;
use App\Services\Support\Portal\Data\PortalTicketInput;
use App\Services\Support\TicketService;

/**
 * Genel formdan talep açar: tek yazıcı olan `TicketService` üzerinden (engel/spam denetimi, kuyruk, SLA, atama,
 * bildirim), ardından ekler ve bilgi bankası olayları. Aynı gönderim kimliği ikinci kez talep açmaz.
 */
class PortalTicketOpener
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly PortalAttachmentStore $attachments,
        private readonly DeflectionRecorder $deflections,
    ) {}

    /**
     * Engelli gönderici için `ticket` null döner; çağıran bunu başarı gibi gösterir (adres/engel oracle'ı yok).
     *
     * @return array{ticket: Ticket|null, rejected: list<array{name: string, reason: string}>}
     */
    public function open(PortalTicketInput $input): array
    {
        try {
            $ticket = $this->tickets->open(new OpenTicketData(
                subject: $input->subject,
                body: $input->body,
                requesterName: $input->name,
                requesterEmail: $input->email,
                channel: TicketChannel::WebForm,
                type: $input->type,
                locale: $input->locale,
                reportedDomain: $input->license?->activation->domain ?? $input->domain,
                idempotencyKey: hash('sha256', 'portal-form|'.$input->submissionId),
                ip: $input->ip,
                // Doğrulanmış lisans: müşteri, kurulum, plan (SLA) ve lisans sahipliği bağlanır; istekçi doğrulanmış sayılır.
                customerId: $input->license?->license->customer_id ?? $input->customerId,
                installationId: $input->license?->activation->installation_id,
                planId: $input->license?->license->plan_id,
                licenseStatus: $input->license?->license->status->value,
                licenseId: $input->license?->license->getKey(),
                senderVerified: $input->license !== null || $input->senderVerified,
            ));
        } catch (SenderBlocked) {
            return ['ticket' => null, 'rejected' => []];
        }

        // Aynı gönderim ikinci kez gelirse mevcut talep döner; ek ve olaylar yalnız ilkinde yazılır.
        if (! $ticket->wasRecentlyCreated) {
            return ['ticket' => $ticket, 'rejected' => []];
        }

        $first = $ticket->messages()->first();
        $rejected = $first !== null && $input->attachments !== [] ? $this->attachments->store($first, $input->attachments) : [];

        $this->deflections->ticketCreatedAnyway($input->suggestedEntryIds, $ticket, $input->locale);

        return ['ticket' => $ticket, 'rejected' => $rejected];
    }
}
