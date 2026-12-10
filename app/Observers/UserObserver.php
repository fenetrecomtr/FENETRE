<?php

namespace App\Observers;

use App\Models\User;
use App\Services\Users\UserProtection;
use Illuminate\Auth\Access\AuthorizationException;

/** Rol, etkinlik durumu ve silme işlemlerinde koruma kurallarını (son Sahip, kendini yükseltme vb.) her yolda uygular. */
class UserObserver
{
    public function __construct(private readonly UserProtection $protection) {}

    public function updating(User $user): void
    {
        if ($user->isDirty(['role', 'is_active'])) {
            $this->protection->guardChange($user, $this->actor());
        }
    }

    public function deleting(User $user): void
    {
        $this->protection->guardDelete($user, $this->actor());
    }

    public function restoring(User $user): void
    {
        $this->protection->guardRestore($user, $this->actor());
    }

    /**
     * İşlemi yapan personel hesabı (konsolda null). Personel dışı bir oturum kullanıcı kaydına dokunamaz:
     * sessizce "sistem işlemi" sayılmaz, reddedilir.
     *
     * @throws AuthorizationException
     */
    private function actor(): ?User
    {
        $actor = auth()->user();

        if ($actor !== null && ! $actor instanceof User) {
            throw new AuthorizationException;
        }

        return $actor;
    }
}
