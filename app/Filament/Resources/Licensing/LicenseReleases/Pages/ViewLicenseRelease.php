<?php

namespace App\Filament\Resources\Licensing\LicenseReleases\Pages;

use App\Filament\Actions\Licensing\ReleaseActions;
use App\Filament\Resources\Licensing\LicenseReleases\LicenseReleaseResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLicenseRelease extends ViewRecord
{
    protected static string $resource = LicenseReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ReleaseActions::publish(),
            ReleaseActions::withdraw(),
            EditAction::make(),
            ReleaseActions::discard(),
        ];
    }
}
