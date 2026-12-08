<?php

namespace App\Http\Resources\Api;

use App\Models\Support\Ticket;
use Illuminate\Http\Request;

/**
 * Destek talebi özeti. İç dikkat alanları (spam puanı, SLA iç sayaçları, birleştirme zinciri) dışarı çıkmaz.
 *
 * @property Ticket $resource
 */
class TicketResource extends ApiResource
{
    public static function schema(): array
    {
        return [
            'id' => ['type' => 'string', 'description' => 'Public identifier (ULID).'],
            'number' => ['type' => 'string', 'description' => 'Human readable ticket number.'],
            'subject' => ['type' => 'string'],
            'type' => ['type' => 'string'],
            'status' => ['type' => 'string'],
            'priority' => ['type' => 'string'],
            'channel' => ['type' => 'string'],
            'customer_id' => ['type' => ['string', 'null'], 'description' => 'Public identifier of the customer.'],
            'requester_name' => ['type' => ['string', 'null']],
            'requester_email' => ['type' => ['string', 'null'], 'format' => 'email'],
            'message_count' => ['type' => 'integer'],
            'first_responded_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            'resolved_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            'closed_at' => ['type' => ['string', 'null'], 'format' => 'date-time'],
            'created_at' => ['type' => 'string', 'format' => 'date-time'],
            'updated_at' => ['type' => 'string', 'format' => 'date-time'],
        ];
    }

    protected function fields(Request $request): array
    {
        $ticket = $this->resource;

        return [
            'id' => $ticket->public_id,
            'number' => $ticket->ticket_no,
            'subject' => $ticket->subject,
            'type' => $ticket->type->value,
            'status' => $ticket->status->value,
            'priority' => $ticket->priority->value,
            'channel' => $ticket->channel->value,
            'customer_id' => $ticket->customer?->public_id,
            'requester_name' => $ticket->requester_name,
            'requester_email' => $ticket->requester_email,
            'message_count' => $ticket->message_count,
            'first_responded_at' => $ticket->first_responded_at?->toIso8601String(),
            'resolved_at' => $ticket->resolved_at?->toIso8601String(),
            'closed_at' => $ticket->closed_at?->toIso8601String(),
            'created_at' => $ticket->created_at?->toIso8601String(),
            'updated_at' => $ticket->updated_at?->toIso8601String(),
        ];
    }
}
