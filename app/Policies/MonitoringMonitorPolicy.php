<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\User;

/**
 * İzleyiciler: görüntüleme `monitoring.view`; oluşturma, düzenleme, duraklatma ve "şimdi denetle" `monitoring.manage`;
 * silme/geri alma kritik `monitoring.delete`. Durum önbelleği alanlarını hiçbir yetenek düzenletmez.
 */
class MonitoringMonitorPolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'manage',
        'update' => 'manage',
        'restore' => 'delete',
        'restoreAny' => 'delete',
    ];

    protected function group(): string
    {
        return 'monitoring';
    }

    /** Uptime/SLA raporunu dışa aktarma. */
    public function export(User $user): bool
    {
        return $user->hasPermission(Permission::MonitoringExport);
    }

    /** Heartbeat anahtarı oluşturma, yenileme ve iptal. */
    public function manageHeartbeatToken(User $user, InstallationMonitor $monitor): bool
    {
        return $user->hasPermission(Permission::MonitoringHeartbeatToken);
    }
}
