<?php

namespace App\Filament\Resources\Cms\Features\Pages;

use App\Filament\Resources\Cms\Features\FeatureGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFeatureGroup extends CreateRecord
{
    protected static string $resource = FeatureGroupResource::class;
}
