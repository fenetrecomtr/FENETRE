<?php

namespace App\Filament\Resources\Cms\Screenshots\Pages;

use App\Filament\Resources\Cms\Screenshots\ScreenshotResource;
use App\Filament\Resources\Concerns\FillsTranslations;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditScreenshot extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = ScreenshotResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }
}
