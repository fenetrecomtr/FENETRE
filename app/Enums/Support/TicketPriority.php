<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Talep önceliği. */
enum TicketPriority: string implements HasColor, HasLabel
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';

    /** Sıralama ağırlığı: büyük değer daha acil. */
    public function weight(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Normal => 2,
            self::High => 3,
            self::Urgent => 4,
        };
    }

    public function getLabel(): string
    {
        return __('support.priority.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Low => 'gray',
            self::Normal => 'info',
            self::High => 'warning',
            self::Urgent => 'danger',
        };
    }
}
