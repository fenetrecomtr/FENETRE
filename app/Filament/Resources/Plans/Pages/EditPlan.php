<?php

namespace App\Filament\Resources\Plans\Pages;

use App\Filament\Resources\Concerns\FillsTranslations;
use App\Filament\Resources\Plans\PlanResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPlan extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = PlanResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }
}
