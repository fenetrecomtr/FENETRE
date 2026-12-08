<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\Monitoring\MonitoringIncident;
use App\Models\User;

/**
 * Olaylar: görüntüleme `incidents.view`; açma, kabul, güncelleme ve çözme `incidents.manage`; halka açık yapma
 * kritik `incidents.publish`. Olaylar hiçbir zaman silinmez (silme/geri alma izni tanımsızdır, reddedilir).
 */
class MonitoringIncidentPolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'manage',
        'update' => 'manage',
    ];

    protected function group(): string
    {
        return 'incidents';
    }

    /** Olayı veya güncellemesini halka açık durum sayfasında yayınlama. */
    public function publish(User $user, MonitoringIncident $incident): bool
    {
        return $user->hasPermission(Permission::IncidentsPublish);
    }
}
