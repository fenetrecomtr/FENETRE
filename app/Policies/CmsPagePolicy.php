<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\Cms\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Sayfalar. Sistem sayfaları silinemez; yayımlanmış/zamanlanmış içerik önce arşivlenmeden silinemez;
 * geri yükleme yalnız silinmiş kayıtta anlamlıdır.
 */
class CmsPagePolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'cms_pages';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Page
            && ! $record->is_system
            && ! $record->hasLiveTranslations()
            && parent::delete($user, $record);
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof Page && $record->trashed() && parent::restore($user, $record);
    }

    /** Yayımlama, zamanlama, yayından kaldırma ve arşivleme. */
    public function publish(User $user, Model $record): bool
    {
        return $user->hasPermission(Permission::CmsPagesPublish);
    }
}
