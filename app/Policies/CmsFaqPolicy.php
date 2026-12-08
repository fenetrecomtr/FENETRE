<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Site\Authorization\ManagesWithSinglePermission;

/** Sık sorulan sorular (grup ve öğeler). */
class CmsFaqPolicy extends PermissionPolicy
{
    use ManagesWithSinglePermission;

    protected function group(): string
    {
        return 'cms_faq';
    }

    protected function managePermission(): Permission
    {
        return Permission::CmsFaqManage;
    }
}
