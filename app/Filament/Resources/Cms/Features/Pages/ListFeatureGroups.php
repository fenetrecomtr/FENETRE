<?php

namespace App\Filament\Resources\Cms\Features\Pages;

use App\Filament\Resources\Cms\Features\FeatureGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFeatureGroups extends ListRecords
{
    protected static string $resource = FeatureGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
