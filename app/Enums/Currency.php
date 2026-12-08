<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Fiyatlarda desteklenen para birimleri (ISO 4217). */
enum Currency: string implements HasLabel
{
    case TRY = 'TRY';
    case USD = 'USD';
    case EUR = 'EUR';

    public function getLabel(): string
    {
        return $this->value.' — '.__('catalog.currencies.'.$this->value);
    }
}
