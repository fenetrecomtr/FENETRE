<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Talep türü. */
enum TicketType: string implements HasLabel
{
    case Question = 'question';
    case Incident = 'incident';
    case Request = 'request';
    case Feedback = 'feedback';

    public function getLabel(): string
    {
        return __('support.type.'.$this->value);
    }
}
