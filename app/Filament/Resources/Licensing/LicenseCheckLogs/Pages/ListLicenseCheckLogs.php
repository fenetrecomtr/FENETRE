<?php

namespace App\Filament\Resources\Licensing\LicenseCheckLogs\Pages;

use App\Auth\Permission;
use App\Filament\Actions\SavedFilterActions;
use App\Filament\Resources\Licensing\LicenseCheckLogs\LicenseCheckLogExporter;
use App\Filament\Resources\Licensing\LicenseCheckLogs\LicenseCheckLogResource;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;

class ListLicenseCheckLogs extends ListRecords
{
    protected static string $resource = LicenseCheckLogResource::class;

    /** Kayıtlı filtrelerin ait olduğu liste anahtarı. */
    public const FILTER_SCOPE = 'license_check_logs';

    protected function getHeaderActions(): array
    {
        return [
            SavedFilterActions::make(self::FILTER_SCOPE),
            ExportAction::make()
                ->label(__('transfers.export_action'))
                ->exporter(LicenseCheckLogExporter::class)
                ->authorize(Permission::LicenseCheckLogsView),
        ];
    }
}
