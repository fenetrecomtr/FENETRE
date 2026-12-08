<?php

namespace App\Filament\Resources\Modules\Pages;

use App\Filament\Resources\Concerns\FillsTranslations;
use App\Filament\Resources\Modules\ModuleResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditModule extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = ModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }
}
