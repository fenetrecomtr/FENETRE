<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Site\Authorization\ManagesWithSinglePermission;

/** Yönlendirmeler ve 404 kayıtları. */
class CmsRedirectPolicy extends PermissionPolicy
{
    use ManagesWithSinglePermission;

    protected function group(): string
    {
        return 'cms_redirects';
    }

    protected function managePermission(): Permission
    {
        return Permission::CmsRedirectsManage;
    }
}
