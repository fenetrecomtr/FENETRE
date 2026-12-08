<?php

namespace App\Filament\Resources\Support\CannedResponses\Pages;

use App\Filament\Resources\Concerns\FillsTranslations;
use App\Filament\Resources\Support\CannedResponses\CannedResponseResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditCannedResponse extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = CannedResponseResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }
}
