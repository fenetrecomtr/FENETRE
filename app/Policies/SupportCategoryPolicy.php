<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Talep kategorileri: kuyruklarla aynı izin grubu (`support_queues`). */
class SupportCategoryPolicy extends SupportQueuePolicy
{
    public function delete(User $user, Model $record): bool
    {
        return PermissionPolicy::delete($user, $record);
    }
}
