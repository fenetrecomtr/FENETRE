<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\Cms\FormSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Form kayıtları (kişisel veri). Kayıtlar yalnız genel siteden gelir: elle oluşturulamaz.
 * Silme (kişisel veriyi silme) ve dışa aktarma ayrı, kritik izinlerdir. Kişisel veriyi silme eylemi önce kaydı yumuşak siler
 * (`delete`), ardından kalıcı siler (`forceDelete`); kalıcı silme yalnız önce silinmiş kayıtta açıktır.
 */
class CmsFormSubmissionPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'cms_forms';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $record instanceof FormSubmission && $record->trashed() && $user->hasPermission(Permission::CmsFormsDelete);
    }

    public function export(User $user): bool
    {
        return $user->hasPermission(Permission::CmsFormsExport);
    }
}
