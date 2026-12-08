<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Hazır yanıt kapsamı. */
enum CannedResponseScope: string implements HasLabel
{
    case Shared = 'shared';
    case Personal = 'personal';

    public function getLabel(): string
    {
        return __('support.canned_scope.'.$this->value);
    }
}
