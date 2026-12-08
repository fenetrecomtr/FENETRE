<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** İleti türü: müşteriye giden yanıt, iç not veya sistem iletisi. */
enum MessageKind: string implements HasLabel
{
    case Reply = 'reply';
    case Note = 'note';
    case System = 'system';

    public function getLabel(): string
    {
        return __('support.message_kind.'.$this->value);
    }
}
