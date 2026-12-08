<?php

namespace App\Services\Support;

use App\Models\Support\Ticket;
use App\Models\User;

/** Talep zaman çizelgesine düşen olayların tek yazım noktası (`support` günlüğü). Kişisel veri YAZILMAZ. */
final class TicketActivity
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(Ticket $ticket, string $event, ?User $actor = null, array $properties = []): void
    {
        $logger = activity('support')->performedOn($ticket)->event($event);

        if ($actor !== null) {
            $logger->causedBy($actor);
        }

        $logger->withProperties($properties)->log($event);
    }
}
