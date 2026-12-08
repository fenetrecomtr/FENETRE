<?php

namespace App\Filament\Resources\Support\Queues\Pages;

use App\Filament\Resources\Concerns\FillsTranslations;
use App\Filament\Resources\Support\Queues\SupportQueueResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditSupportQueue extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = SupportQueueResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }
}
