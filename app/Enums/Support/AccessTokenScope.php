<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** Erişim jetonu kapsamı: tek talep veya e-posta ile talep arama. */
enum AccessTokenScope: string implements HasLabel
{
    case Ticket = 'ticket';
    case Lookup = 'lookup';

    public function getLabel(): string
    {
        return __('support.token_scope.'.$this->value);
    }
}
