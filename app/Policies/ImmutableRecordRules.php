<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Değiştirilemez kayıtların ortak politika kuralları (trait; `PermissionPolicy` alt sınıfları kullanır): kayıtlar ASLA silinmez,
 * geri yüklenmez veya kalıcı silinmez (Sahip dahil — `Gate::before` kayıt durumu yeteneklerini politikaya bırakır).
 * Finansal kayıtlarda (faturalama) düzeltme iptal, kredi notu veya ters kayıtla; müşteri yanıtı gibi salt-ekleme kayıtlarda
 * yeni kayıtla yapılır.
 */
trait ImmutableRecordRules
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
}
