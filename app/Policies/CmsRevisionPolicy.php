<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Sürüm geçmişi: salt eklemelidir (düzenlenmez, silinmez). Görüntüleme, içerik görüntüleme izinlerinden
 * (sayfa, yazı, katalog profili) birine; geri yükleme `cms_revisions.restore` iznine bağlıdır.
 */
class CmsRevisionPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'cms_revisions';
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::CmsPagesView)
            || $user->hasPermission(Permission::CmsPostsView)
            || $user->hasPermission(Permission::CmsCatalogProfilesView);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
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

    public function restore(User $user, Model $record): bool
    {
        return $user->hasPermission(Permission::CmsRevisionsRestore);
    }
}
