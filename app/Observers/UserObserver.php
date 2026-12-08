<?php

namespace App\Observers;

use App\Models\User;
use App\Services\Users\UserProtection;

/** Rol, etkinlik durumu ve silme işlemlerinde koruma kurallarını (son Sahip, kendini yükseltme vb.) her yolda uygular. */
class UserObserver
{
    public function __construct(private readonly UserProtection $protection) {}

    public function updating(User $user): void
    {
        if ($user->isDirty(['role', 'is_active'])) {
            $this->protection->guardChange($user, auth()->user());
        }
    }

    public function deleting(User $user): void
    {
        $this->protection->guardDelete($user, auth()->user());
    }

    public function restoring(User $user): void
    {
        $this->protection->guardRestore($user, auth()->user());
    }
}
