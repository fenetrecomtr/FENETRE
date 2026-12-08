<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasLabel;

/** Olayın neden kapandığı. */
enum IncidentResolveReason: string implements HasLabel
{
    case Recovered = 'recovered';
    case Manual = 'manual';
    case InstallationRemoved = 'installation_removed';
    case MonitoringDisabled = 'monitoring_disabled';

    public function getLabel(): string
    {
        return __('monitoring.incident.resolve_reasons.'.$this->value);
    }
}
