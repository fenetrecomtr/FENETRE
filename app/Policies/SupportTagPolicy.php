<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Etiketler: kuyruklarla aynı izin grubu; etiketler soft delete içermediği için geri alma yoktur. */
class SupportTagPolicy extends SupportQueuePolicy
{
    public function delete(User $user, Model $record): bool
    {
        return PermissionPolicy::delete($user, $record);
    }

    public function restore(User $user, Model $record): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }
}
