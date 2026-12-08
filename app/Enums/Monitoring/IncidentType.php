<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasLabel;

/** Olayın açılış nedeni. */
enum IncidentType: string implements HasLabel
{
    case Down = 'down';
    case Degraded = 'degraded';
    case Stale = 'stale';
    case Flapping = 'flapping';
    case Certificate = 'certificate';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return __('monitoring.incident.types.'.$this->value);
    }

    /** Sağlıksız bir durumdan olay türü türetir. */
    public static function fromState(HealthState $state): self
    {
        return match ($state) {
            HealthState::Degraded => self::Degraded,
            HealthState::Stale => self::Stale,
            HealthState::Flapping => self::Flapping,
            default => self::Down,
        };
    }
}
