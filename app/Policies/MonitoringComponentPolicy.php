<?php

namespace App\Policies;

/** Durum sayfası bileşenleri: görüntüleme `monitoring_settings.view`; oluşturma, düzenleme ve silme `monitoring_settings.manage`. */
class MonitoringComponentPolicy extends PermissionPolicy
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
        return 'monitoring_settings';
    }
}
