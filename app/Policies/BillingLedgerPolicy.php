<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Cari defter: salt-ekleme; yalnız görüntülenir. Elle düzeltme ayrı kritik izinle (`adjust`) yeni satır olarak yazılır. */
class BillingLedgerPolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'ledger';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }

    public function adjust(User $user): bool
    {
        return $this->can($user, 'adjust');
    }
}
