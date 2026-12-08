<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Müşteriler. Kalıcı silme ve geri yükleme yalnızca silinmiş (çöp kutusundaki) kayıtta anlamlıdır. */
class CustomerPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'customers';
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof Customer && $record->trashed() && parent::restore($user, $record);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $record instanceof Customer && $record->trashed() && parent::forceDelete($user, $record);
    }
}
