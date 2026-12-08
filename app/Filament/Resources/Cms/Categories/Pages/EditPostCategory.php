<?php

namespace App\Filament\Resources\Cms\Categories\Pages;

use App\Filament\Resources\Cms\Categories\PostCategoryResource;
use App\Filament\Resources\Cms\Concerns\EditsWithSeo;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPostCategory extends EditRecord
{
    use EditsWithSeo;

    protected static string $resource = PostCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }
}
