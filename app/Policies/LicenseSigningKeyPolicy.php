<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * İmza anahtarları (`signing_keys.*`): panelde yalnızca genel kısım görünür. Anahtar üretimi komut satırıyla
 * yapılır (özel anahtar sunucuda yazılır); panelden yalnızca etkinleştirme/emekli etme (`manage`) yapılır.
 */
class LicenseSigningKeyPolicy extends PermissionPolicy
{
    protected array $actions = [
        'activate' => 'manage',
        'retire' => 'manage',
    ];

    protected function group(): string
    {
        return 'signing_keys';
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

    public function activate(User $user, Model $record): bool
    {
        return $this->allows($user, 'activate');
    }

    public function retire(User $user, Model $record): bool
    {
        return $this->allows($user, 'retire');
    }
}
