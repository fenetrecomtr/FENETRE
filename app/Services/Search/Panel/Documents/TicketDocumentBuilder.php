<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\Support\Ticket;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Model;

/** Destek talebi: konu, bilet numarası, talep eden ve alan adıyla bulunur. */
final class TicketDocumentBuilder extends BaseDocumentBuilder
{
    public function type(): SearchEntityType
    {
        return SearchEntityType::Ticket;
    }

    public function model(): string
    {
        return Ticket::class;
    }

    public function watchedAttributes(): array
    {
        return ['subject', 'ticket_no', 'requester_email', 'requester_name', 'reported_domain'];
    }

    /** @param  Ticket  $record */
    public function build(Model $record): array
    {
        return [new SearchDocumentData(
            type: SearchEntityType::Ticket,
            publicId: $record->public_id,
            title: $record->subject,
            subtitle: '#'.$record->ticket_no,
            keywords: [$record->ticket_no, $record->requester_email, $record->requester_name, $record->reported_domain],
            requiredPermission: Permission::TicketsView->value,
            sourceUpdatedAt: $record->updated_at,
        )];
    }
}
