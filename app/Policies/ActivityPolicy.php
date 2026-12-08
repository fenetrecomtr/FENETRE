<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/**
 * Etkinlik günlüğü salt-eklemedir: görüntüleme `activity_log.view` izniyle yapılır, düzenleme/silme
 * hiç kimseye (Sahip dahil) açılmaz. `Gate::before` bu yetenekleri bilerek atlamaz.
 */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ActivityLogView);
    }

    public function view(User $user, Activity $activity): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Activity $activity): bool
    {
        return false;
    }

    public function delete(User $user, Activity $activity): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Activity $activity): bool
    {
        return false;
    }

    public function forceDelete(User $user, Activity $activity): bool
    {
        return false;
    }
}
