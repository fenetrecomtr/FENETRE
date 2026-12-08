<?php

namespace App\Site\Authorization;

use App\Auth\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * "Yönet" tipi tek izinle korunan kaynaklar (kategori, SSS, menü, yönlendirme...): tüm yazma yetenekleri
 * tek izne bağlanır, görüntüleme grubun `view` iznine kalır. `PermissionPolicy` alt sınıflarında kullanılır.
 */
trait ManagesWithSinglePermission
{
    /** Yazma yeteneklerinin gerektirdiği izin. */
    abstract protected function managePermission(): Permission;

    public function create(User $user): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function update(User $user, Model $record): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function restore(User $user, Model $record): bool
    {
        return $user->hasPermission($this->managePermission());
    }

    public function restoreAny(User $user): bool
    {
        return $user->hasPermission($this->managePermission());
    }
}
