<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\Cms\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Blog yazıları: yayımlanmış/zamanlanmış yazı önce arşivlenmeden silinemez. */
class CmsPostPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'cms_posts';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Post && ! $record->hasLiveTranslations() && parent::delete($user, $record);
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof Post && $record->trashed() && parent::restore($user, $record);
    }

    public function publish(User $user, Model $record): bool
    {
        return $user->hasPermission(Permission::CmsPostsPublish);
    }
}
