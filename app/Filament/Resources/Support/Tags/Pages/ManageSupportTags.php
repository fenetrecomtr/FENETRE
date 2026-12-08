<?php

namespace App\Filament\Resources\Support\Tags\Pages;

use App\Filament\Resources\Support\Tags\SupportTagResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSupportTags extends ManageRecords
{
    protected static string $resource = SupportTagResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
