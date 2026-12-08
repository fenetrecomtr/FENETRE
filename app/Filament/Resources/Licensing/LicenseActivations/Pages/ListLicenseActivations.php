<?php

namespace App\Filament\Resources\Licensing\LicenseActivations\Pages;

use App\Filament\Actions\SavedFilterActions;
use App\Filament\Resources\Licensing\LicenseActivations\LicenseActivationResource;
use Filament\Resources\Pages\ListRecords;

class ListLicenseActivations extends ListRecords
{
    protected static string $resource = LicenseActivationResource::class;

    /** Kayıtlı filtrelerin ait olduğu liste anahtarı. */
    public const FILTER_SCOPE = 'license_activations';

    protected function getHeaderActions(): array
    {
        return [SavedFilterActions::make(self::FILTER_SCOPE)];
    }
}
