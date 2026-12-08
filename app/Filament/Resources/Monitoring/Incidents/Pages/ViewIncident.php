<?php

namespace App\Filament\Resources\Monitoring\Incidents\Pages;

use App\Filament\Resources\Monitoring\Incidents\Actions\IncidentActions;
use App\Filament\Resources\Monitoring\Incidents\IncidentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewIncident extends ViewRecord
{
    protected static string $resource = IncidentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            IncidentActions::acknowledge(),
            IncidentActions::addUpdate(),
            IncidentActions::addPublicUpdate(),
            IncidentActions::publish(),
            IncidentActions::unpublish(),
            IncidentActions::resolve(),
            EditAction::make(),
        ];
    }
}
