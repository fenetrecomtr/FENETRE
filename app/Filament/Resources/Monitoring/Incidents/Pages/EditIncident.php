<?php

namespace App\Filament\Resources\Monitoring\Incidents\Pages;

use App\Filament\Resources\Monitoring\Incidents\IncidentResource;
use Filament\Resources\Pages\EditRecord;

/** Olay düzenleme: yalnız kök neden ve postmortem (formda başka alan yoktur). */
class EditIncident extends EditRecord
{
    protected static string $resource = IncidentResource::class;
}
