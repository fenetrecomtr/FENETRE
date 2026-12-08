<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\Support\CannedResponse;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Hazır yanıtlar. Paylaşılanlar `support_canned.manage` ile yönetilir; kişisel yanıtlar yalnız sahibinindir
 * ve `tickets.update` ile kullanılır. Başkasının kişisel yanıtı kimseye (Sahip dahil) görünmez/değişmez.
 */
class SupportCannedResponsePolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'support_canned';
    }

    /** Liste: yanıt yazabilen (kullanabilen) veya yönetebilen herkes; kapsam sorguda sahibe daraltılır. */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::TicketsUpdate) || $user->hasPermission(Permission::SupportCannedManage);
    }

    public function view(User $user, Model $record): bool
    {
        return $record instanceof CannedResponse && $this->canUse($user, $record);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof CannedResponse && $this->canModify($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->update($user, $record);
    }

    public function deleteAny(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->update($user, $record);
    }

    public function restoreAny(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    private function isPersonal(CannedResponse $response): bool
    {
        return $response->scope->value === 'personal';
    }

    private function canUse(User $user, CannedResponse $response): bool
    {
        if ($this->isPersonal($response)) {
            return $response->owner_id === $user->getKey() && $user->hasPermission(Permission::TicketsUpdate);
        }

        return $user->hasPermission(Permission::TicketsUpdate) || $user->hasPermission(Permission::SupportCannedManage);
    }

    private function canModify(User $user, CannedResponse $response): bool
    {
        if ($this->isPersonal($response)) {
            return $response->owner_id === $user->getKey() && $user->hasPermission(Permission::TicketsUpdate);
        }

        return $user->hasPermission(Permission::SupportCannedManage);
    }
}
