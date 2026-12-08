<?php

namespace App\Policies;

/** Bakım pencereleri: görüntüleme `maintenance_windows.view`; oluşturma, düzenleme, iptal ve silme `maintenance_windows.manage`. */
class MonitoringMaintenanceWindowPolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'manage',
        'update' => 'manage',
        'delete' => 'manage',
        'deleteAny' => 'manage',
        'restore' => 'manage',
        'restoreAny' => 'manage',
    ];

    protected function group(): string
    {
        return 'maintenance_windows';
    }
}
