<?php

namespace App\Policies;

/** İzleme geçmişi (durum geçişleri ve ölçümler): izleme görüntüleme iznine bağlı, salt okunur. */
class MonitoringRecordPolicy extends ReadOnlyPermissionPolicy
{
    protected function group(): string
    {
        return 'monitoring';
    }
}
