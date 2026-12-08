<?php

namespace App\Filament\Resources\Cms\Authors\Pages;

use App\Filament\Resources\Cms\Authors\AuthorResource;
use App\Filament\Resources\Cms\Concerns\EditsWithSeo;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditAuthor extends EditRecord
{
    use EditsWithSeo;

    protected static string $resource = AuthorResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }
}
