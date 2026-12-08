<?php

namespace App\Enums\Support;

use Filament\Support\Contracts\HasLabel;

/** SLA hedef durumu. */
enum SlaBreachState: string implements HasLabel
{
    case OnTrack = 'on_track';
    case Warning = 'warning';
    case Breached = 'breached';
    case Paused = 'paused';

    public function getLabel(): string
    {
        return __('support.sla_state.'.$this->value);
    }
}
