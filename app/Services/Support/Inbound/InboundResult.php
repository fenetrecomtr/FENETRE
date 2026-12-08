<?php

namespace App\Services\Support\Inbound;

use App\Enums\Support\InboundOutcome;
use App\Models\Support\InboundEmail;
use App\Models\Support\Ticket;

/** Bir gelen e-postanın işlenme sonucu: günlük satırı ve (varsa) ileti düşen talep. */
final readonly class InboundResult
{
    public function __construct(
        public InboundOutcome $outcome,
        public InboundEmail $email,
        public ?Ticket $ticket = null,
    ) {}
}
