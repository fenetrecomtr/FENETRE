<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Plan/modül pazarlama profilleri. Profil katalog kaydına bağlı olduğundan ayrıca oluşturma/silme izni yoktur:
 * oluşturma ve düzenleme `update` iznine bağlıdır, silme yoktur (katalog kaydı pasifleşince profil gizlenir).
 */
class CmsCatalogProfilePolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'update',
    ];

    protected function group(): string
    {
        return 'cms_catalog_profiles';
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function publish(User $user, Model $record): bool
    {
        return $user->hasPermission(Permission::CmsCatalogProfilesPublish);
    }
}
