<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Site\Authorization\ManagesWithSinglePermission;

/** Karşılaştırma özellik grupları ve satırları. */
class CmsFeaturePolicy extends PermissionPolicy
{
    use ManagesWithSinglePermission;

    protected function group(): string
    {
        return 'cms_features';
    }

    protected function managePermission(): Permission
    {
        return Permission::CmsFeaturesManage;
    }
}
