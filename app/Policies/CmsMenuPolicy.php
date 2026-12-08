<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\User;
use App\Site\Authorization\ManagesWithSinglePermission;
use Illuminate\Database\Eloquent\Model;

/** Menüler: konumlar tohumlanır; oluşturulamaz ve silinemez, yalnız öğeleri düzenlenir (bkz. `CmsMenuItemPolicy`). */
class CmsMenuPolicy extends PermissionPolicy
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

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
