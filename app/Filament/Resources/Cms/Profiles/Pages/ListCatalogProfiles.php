<?php

namespace App\Filament\Resources\Cms\Profiles\Pages;

use App\Filament\Resources\Cms\Profiles\CatalogProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCatalogProfiles extends ListRecords
{
    protected static string $resource = CatalogProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
