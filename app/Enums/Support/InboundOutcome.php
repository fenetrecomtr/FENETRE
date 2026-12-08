<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Gelen e-postanın işlenme sonucu. */
enum InboundOutcome: string implements HasLabel
{
    case TicketCreated = 'ticket_created';
    case ReplyAdded = 'reply_added';
    case IgnoredAuto = 'ignored_auto';
    case IgnoredLoop = 'ignored_loop';
    case Blocked = 'blocked';
    case Spam = 'spam';
    case Failed = 'failed';
    case Duplicate = 'duplicate';

    public function getLabel(): string
    {
        return __('support.inbound_outcome.'.$this->value);
    }
}
