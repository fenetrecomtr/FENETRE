<?php

namespace App\Filament\Resources\Licensing\LicenseReleases\Pages;

use App\Filament\Resources\Licensing\LicenseReleases\LicenseReleaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLicenseReleases extends ListRecords
{
    protected static string $resource = LicenseReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
