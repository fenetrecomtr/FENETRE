<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Engellenen gönderici türü. */
enum BlockedSenderType: string implements HasLabel
{
    case Email = 'email';
    case Domain = 'domain';
    case Ip = 'ip';

    public function getLabel(): string
    {
        return __('support.blocked_sender_type.'.$this->value);
    }
}
