<?php

namespace App\Services\Support\Exceptions;

use App\Enums\Support\TicketStatus;
use DomainException;

/** Durum makinesinin izin vermediği geçiş denendi (panelde bildirim, API'de 409). */
class InvalidTicketTransition extends DomainException
{
    public static function between(TicketStatus $from, TicketStatus $to): self
    {
        return new self(__('support.errors.invalid_transition', ['from' => $from->getLabel(), 'to' => $to->getLabel()]));
    }
}
