<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * API jetonları (`api_tokens.*`): görme/oluşturma izne bağlıdır; jeton düzenlenmez ve silinmez,
 * yalnızca iptal edilir (iptal işlemi kendi izniyle ayrıca denetlenir).
 */
class ApiTokenPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'api_tokens';
    }

    public function viewAny(User $user): bool
    {
        return $user->can('api_tokens.view') || $user->can('api_tokens.view_all');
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
