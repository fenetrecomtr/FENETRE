<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** İletiyi yazan taraf. */
enum MessageAuthorType: string implements HasLabel
{
    case Agent = 'agent';
    case Requester = 'requester';
    case System = 'system';

    public function getLabel(): string
    {
        return __('support.author_type.'.$this->value);
    }
}
