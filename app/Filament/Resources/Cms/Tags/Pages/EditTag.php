<?php

namespace App\Filament\Resources\Cms\Tags\Pages;

use App\Filament\Resources\Cms\Concerns\EditsWithSeo;
use App\Filament\Resources\Cms\Tags\TagResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTag extends EditRecord
{
    use EditsWithSeo;

    protected static string $resource = TagResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
