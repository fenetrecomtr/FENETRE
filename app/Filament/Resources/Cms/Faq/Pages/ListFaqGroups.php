<?php

namespace App\Filament\Resources\Cms\Faq\Pages;

use App\Filament\Resources\Cms\Faq\FaqGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFaqGroups extends ListRecords
{
    protected static string $resource = FaqGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
