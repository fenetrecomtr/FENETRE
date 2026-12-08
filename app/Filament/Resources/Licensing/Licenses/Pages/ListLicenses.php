<?php

namespace App\Filament\Resources\Licensing\Licenses\Pages;

use App\Filament\Actions\SavedFilterActions;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLicenses extends ListRecords
{
    protected static string $resource = LicenseResource::class;

    /** Kayıtlı filtrelerin ait olduğu liste anahtarı. */
    public const FILTER_SCOPE = 'licenses';

    protected function getHeaderActions(): array
    {
        return [
            SavedFilterActions::make(self::FILTER_SCOPE),
            CreateAction::make(),
        ];
    }
}
