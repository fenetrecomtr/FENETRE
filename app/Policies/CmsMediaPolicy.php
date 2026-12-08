<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Site\Authorization\ManagesWithSinglePermission;

/** Site medya kütüphanesi kayıtları ve ekran görüntüleri. */
class CmsMediaPolicy extends PermissionPolicy
{
    use ManagesWithSinglePermission;

    protected function group(): string
    {
        return 'cms_media';
    }

    protected function managePermission(): Permission
    {
        return Permission::CmsMediaManage;
    }
}
