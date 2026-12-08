<?php

namespace App\Policies;

use App\Enums\Licensing\ActivationStatus;
use App\Models\LicenseActivation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Alan adı bağları (`activations.*`): yalnızca listelenir ve görüntülenir. Bağı yalnızca ERP'nin `activate`
 * çağrısı oluşturur; yönetici yalnızca aktif bağı sıfırlayabilir. Bağ kaydı hiçbir koşulda silinmez.
 */
class LicenseActivationPolicy extends PermissionPolicy
{
    protected array $actions = [
        'release' => 'reset',
    ];

    protected function group(): string
    {
        return 'activations';
    }

    public function create(User $user): bool
    {
        return false;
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

    /** Bağ sıfırlama (kritik izin): yalnızca aktif bağda anlamlıdır. */
    public function release(User $user, LicenseActivation $activation): bool
    {
        return $activation->status === ActivationStatus::Active && $this->allows($user, 'release');
    }
}
