<?php

namespace App\Policies;

use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Modüller. Bir plana bağlı modül silinemez (plan içeriği sessizce bozulmasın);
 * kalıcı silme ve geri yükleme yalnızca silinmiş kayıtta anlamlıdır.
 */
class ModulePolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'modules';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Module && ! $record->plans()->exists() && parent::delete($user, $record);
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof Module && $record->trashed() && parent::restore($user, $record);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $record instanceof Module && $record->trashed() && parent::forceDelete($user, $record);
    }
}
