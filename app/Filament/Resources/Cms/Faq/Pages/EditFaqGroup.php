<?php

namespace App\Filament\Resources\Cms\Faq\Pages;

use App\Filament\Resources\Cms\Faq\FaqGroupResource;
use App\Filament\Resources\Concerns\FillsTranslations;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditFaqGroup extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = FaqGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make(), RestoreAction::make()];
    }
}
