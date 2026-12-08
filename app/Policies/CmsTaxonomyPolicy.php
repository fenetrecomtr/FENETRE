<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Site\Authorization\ManagesWithSinglePermission;

/** Blog kategorileri, etiketler ve yazarlar. */
class CmsTaxonomyPolicy extends PermissionPolicy
{
    use ManagesWithSinglePermission;

    protected function group(): string
    {
        return 'cms_taxonomy';
    }

    protected function managePermission(): Permission
    {
        return Permission::CmsTaxonomyManage;
    }
}
