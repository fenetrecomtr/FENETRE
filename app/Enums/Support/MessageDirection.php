<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** İleti yönü. */
enum MessageDirection: string implements HasLabel
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';
    case Internal = 'internal';

    public function getLabel(): string
    {
        return __('support.message_direction.'.$this->value);
    }
}
