<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Vergi oranları: herkes (yetkiliyse) görür; oluşturma/düzenleme kritik `manage` iznine bağlıdır, silinmez (`valid_to` ile kapanır). */
class BillingTaxRatePolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'tax_rates';
    }

    public function create(User $user): bool
    {
        return $this->can($user, 'manage');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->can($user, 'manage');
    }
}
