<?php

namespace App\Filament\Resources\Support\SlaPolicies\Pages;

use App\Filament\Resources\Support\SlaPolicies\SupportSlaPolicyResource;
use App\Models\Support\SupportSlaPolicy;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditSupportSlaPolicy extends EditRecord
{
    protected static string $resource = SupportSlaPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->hidden(fn (SupportSlaPolicy $record): bool => $record->is_default), RestoreAction::make()];
    }
}
