<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Bilgi bankası öneri (deflection) olayı. */
enum DeflectionEvent: string implements HasLabel
{
    case Suggested = 'suggested';
    case Helpful = 'helpful';
    case NotHelpful = 'not_helpful';
    case TicketCreatedAnyway = 'ticket_created_anyway';

    public function getLabel(): string
    {
        return __('support.deflection_event.'.$this->value);
    }
}
