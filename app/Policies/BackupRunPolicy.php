<?php

namespace App\Policies;

/** Yedek kayıtları: yalnız görüntülenir (`backups.view`); kayıt silinemez, değiştirilemez, geri yüklenemez. */
class BackupRunPolicy extends ReadOnlyPermissionPolicy
{
    protected function group(): string
    {
        return 'backups';
    }
}
