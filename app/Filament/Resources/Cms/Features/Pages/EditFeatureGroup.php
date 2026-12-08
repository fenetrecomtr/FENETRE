<?php

namespace App\Filament\Resources\Cms\Features\Pages;

use App\Filament\Resources\Cms\Features\FeatureGroupResource;
use App\Filament\Resources\Concerns\FillsTranslations;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFeatureGroup extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = FeatureGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
