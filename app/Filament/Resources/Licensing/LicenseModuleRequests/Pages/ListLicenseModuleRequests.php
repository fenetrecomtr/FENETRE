<?php

namespace App\Filament\Resources\Licensing\LicenseModuleRequests\Pages;

use App\Filament\Actions\SavedFilterActions;
use App\Filament\Resources\Licensing\LicenseModuleRequests\LicenseModuleRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListLicenseModuleRequests extends ListRecords
{
    protected static string $resource = LicenseModuleRequestResource::class;

    /** Kayıtlı filtrelerin ait olduğu liste anahtarı. */
    public const FILTER_SCOPE = 'license_module_requests';

    protected function getHeaderActions(): array
    {
        return [SavedFilterActions::make(self::FILTER_SCOPE)];
    }
}
