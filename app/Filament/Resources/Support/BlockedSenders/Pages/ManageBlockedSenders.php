<?php

namespace App\Filament\Resources\Support\BlockedSenders\Pages;

use App\Filament\Resources\Support\BlockedSenders\BlockedSenderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBlockedSenders extends ManageRecords
{
    protected static string $resource = BlockedSenderResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
