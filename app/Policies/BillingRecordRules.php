<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Finansal kayıtların ortak politika kuralları (trait; `PermissionPolicy` alt sınıfları kullanır): kayıtlar ASLA silinmez, geri yüklenmez veya kalıcı silinmez (Sahip dahil —
 * `Gate::before` kayıt durumu yeteneklerini politikaya bırakır). Düzeltme iptal, kredi notu veya ters kayıtla yapılır.
 */
trait BillingRecordRules
{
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
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /** Politika sınıfının izin grubu (`orders`, `invoices` ...). */
    abstract protected function group(): string;

    /** Verilen izin eylemi kullanıcıda var mı? (`group().eylem`) */
    protected function can(User $user, string $action): bool
    {
        $permission = Permission::tryFrom($this->group().'.'.$action);

        return $permission !== null && $user->hasPermission($permission);
    }
}
