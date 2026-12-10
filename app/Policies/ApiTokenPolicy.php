<?php

namespace App\Policies;

use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * API jetonları (`api_tokens.*`): kullanıcı kendi jetonunu `api_tokens.view` ile görür, başkasınınkini `api_tokens.view_all` ile.
 * Jeton düzenlenmez ve silinmez; yalnızca iptal/yenilenir: kendi jetonu `api_tokens.revoke`, başkasınınki `api_tokens.revoke_all` ister.
 * Bu sınıf sahiplik kuralının tek kaynağıdır; Filament kaynağı kuralları `Gate::allows(...)` ile buraya delege eder.
 */
class ApiTokenPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'api_tokens';
    }

    public function viewAny(User $user): bool
    {
        return $this->can($user, 'view') || $this->can($user, 'view_all');
    }

    /** Tüm jetonları görme izni ya da kendi jetonu için görme izni. */
    public function view(User $user, Model $record): bool
    {
        return $this->can($user, 'view_all') || ($this->owns($user, $record) && $this->can($user, 'view'));
    }

    /** Jetonu iptal eder: kendi jetonu `revoke`, başkasınınki `revoke_all` ister. */
    public function revoke(User $user, Model $record): bool
    {
        return $this->owns($user, $record) ? $this->can($user, 'revoke') : $this->can($user, 'revoke_all');
    }

    /** Jetonu yeniler: iptalle aynı yetki kuralına tabidir (yeni jeton eskisinin kapsamını taşır). */
    public function renew(User $user, Model $record): bool
    {
        return $this->revoke($user, $record);
    }

    /** Jeton bu kullanıcıya mı ait? */
    private function owns(User $user, Model $record): bool
    {
        return $record instanceof PersonalAccessToken
            && $record->tokenable_type === $user->getMorphClass()
            && (int) $record->tokenable_id === (int) $user->getKey();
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
}
