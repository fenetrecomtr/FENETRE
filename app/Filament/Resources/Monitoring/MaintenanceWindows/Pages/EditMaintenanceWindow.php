<?php

namespace App\Filament\Resources\Monitoring\MaintenanceWindows\Pages;

use App\Auth\Permission;
use App\Filament\Resources\Concerns\FillsTranslations;
use App\Filament\Resources\Monitoring\MaintenanceWindows\MaintenanceWindowResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Gate;

class EditMaintenanceWindow extends EditRecord
{
    use FillsTranslations;

    protected static string $resource = MaintenanceWindowResource::class;

    /**
     * Halka açık yayın alanları yalnız `incidents.publish` iznine sahip kullanıcıdan kabul edilir.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return Gate::allows(Permission::IncidentsPublish->value)
            ? $data
            : array_diff_key($data, array_flip(['is_public', 'public_message']));
    }
}
