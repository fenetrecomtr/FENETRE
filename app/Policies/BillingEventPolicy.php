<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Sağlayıcı olayları (webhook): salt okunur; yeniden işleme kritik ayrı bir izne bağlıdır. */
class BillingEventPolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'billing_events';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }

    public function reprocess(User $user, Model $record): bool
    {
        return $this->can($user, 'reprocess');
    }
}
