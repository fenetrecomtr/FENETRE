<?php

namespace App\Policies;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Planlar. Kalıcı silme ve geri yükleme yalnızca silinmiş kayıtta anlamlıdır. */
class PlanPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'plans';
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof Plan && $record->trashed() && parent::restore($user, $record);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $record instanceof Plan && $record->trashed() && parent::forceDelete($user, $record);
    }
}
