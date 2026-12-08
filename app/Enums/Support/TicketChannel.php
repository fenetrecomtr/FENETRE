<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Talebin geldiği kanal; telefon ve WhatsApp ajan tarafından elle kaydedilir. */
enum TicketChannel: string implements HasLabel
{
    case Email = 'email';
    case WebForm = 'web_form';
    case Erp = 'erp';
    case Panel = 'panel';
    case Phone = 'phone';
    case Whatsapp = 'whatsapp';

    public function getLabel(): string
    {
        return __('support.channel.'.$this->value);
    }
}
