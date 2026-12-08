<?php

namespace App\Filament\Resources\Monitoring\MaintenanceWindows\Pages;

use App\Auth\Permission;
use App\Filament\Resources\Monitoring\MaintenanceWindows\MaintenanceWindowResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Gate;

class CreateMaintenanceWindow extends CreateRecord
{
    protected static string $resource = MaintenanceWindowResource::class;

    /**
     * Halka açık yayın kritik bir izne bağlıdır: izni olmayanın gönderdiği alanlar (arayüz gizlese de) atılır.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return Gate::allows(Permission::IncidentsPublish->value)
            ? $data
            : array_diff_key($data, array_flip(['is_public', 'public_message']));
    }
}
