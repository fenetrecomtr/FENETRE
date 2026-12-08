<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasLabel;

/** Olay güncelleme zincirinin aşamaları (Statuspage modeli) ve serbest not. */
enum IncidentUpdateKind: string implements HasLabel
{
    case Investigating = 'investigating';
    case Identified = 'identified';
    case Monitoring = 'monitoring';
    case Resolved = 'resolved';
    case Note = 'note';

    public function getLabel(): string
    {
        return __('monitoring.incident.update_kinds.'.$this->value);
    }
}
