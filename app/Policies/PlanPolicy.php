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

    /** Lisansa, aboneliğe ya da siparişe bağlı plan silinemez: soft-delete kısıtlayıcı yabancı anahtarı aşar ve geçmiş kayıtlar plansız kalırdı. */
    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Plan && ! $record->isReferenced() && parent::delete($user, $record);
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
