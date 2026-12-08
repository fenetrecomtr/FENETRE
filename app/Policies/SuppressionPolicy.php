<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\Comms\Suppression;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Bastırma listesi: görüntüleme `message_suppressions.view`, ekleme ve kaldırma `message_suppressions.manage`.
 * Kayıt asla silinmez; kaldırma `lifted_at` doldurur ve yalnız geçerli kayıtta anlamlıdır.
 */
class SuppressionPolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'manage',
        'update' => 'manage',
    ];

    protected function group(): string
    {
        return 'message_suppressions';
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }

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

    /** Geçerli kaydı kaldırır. Şikayet kaydının kaldırılması ek olarak parola doğrulaması (sudo) ister; bu eylemde uygulanır. */
    public function lift(User $user, Suppression $suppression): bool
    {
        return $user->hasPermission(Permission::MessageSuppressionsManage) && $suppression->isEffective();
    }
}
