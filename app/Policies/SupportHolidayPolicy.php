<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Destek tatilleri: SLA politikalarıyla aynı izin grubu (`support_sla`). Tatiller soft delete içermez. */
class SupportHolidayPolicy extends SupportSlaPolicyPolicy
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
