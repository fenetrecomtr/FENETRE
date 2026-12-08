<?php

namespace App\Filament\Resources\Support\Categories\Pages;

use App\Filament\Resources\Support\Categories\SupportCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSupportCategories extends ManageRecords
{
    protected static string $resource = SupportCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
