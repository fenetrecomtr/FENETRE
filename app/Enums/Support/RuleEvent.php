<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Kural motorunun çalıştığı olay. */
enum RuleEvent: string implements HasLabel
{
    case Created = 'created';
    case CustomerReply = 'customer_reply';

    public function getLabel(): string
    {
        return __('support.rule_event.'.$this->value);
    }
}
