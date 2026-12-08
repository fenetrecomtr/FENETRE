<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Olay yaşam döngüsü: açık -> kabul edildi -> çözüldü. */
enum IncidentStatus: string implements HasColor, HasLabel
{
    case Open = 'open';
    case Acknowledged = 'acknowledged';
    case Resolved = 'resolved';

    public function getLabel(): string
    {
        return __('monitoring.incident.statuses.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::Acknowledged => 'warning',
            self::Resolved => 'success',
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Resolved;
    }
}
