<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Site\Authorization\ManagesWithSinglePermission;

/** Menü öğeleri: menü yönetme iznine bağlıdır; öğe eklenir, düzenlenir ve silinir. */
class CmsMenuItemPolicy extends PermissionPolicy
{
    use ManagesWithSinglePermission;

    protected function group(): string
    {
        return 'cms_menus';
    }

    protected function managePermission(): Permission
    {
        return Permission::CmsMenusManage;
    }
}
