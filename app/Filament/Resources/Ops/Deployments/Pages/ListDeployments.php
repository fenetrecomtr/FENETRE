<?php

namespace App\Filament\Resources\Ops\Deployments\Pages;

use App\Filament\Resources\Ops\Deployments\DeploymentResource;
use Filament\Resources\Pages\ListRecords;

class ListDeployments extends ListRecords
{
    protected static string $resource = DeploymentResource::class;
}
