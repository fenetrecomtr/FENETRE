<?php

namespace App\Policies;

use App\Models\User;

/** Faturalama profili müşteri kaydının parçasıdır: müşteri izinleriyle yönetilir, silinmez. */
class BillingProfilePolicy extends PermissionPolicy
{
    use BillingRecordRules;

    protected array $actions = ['create' => 'update'];

    protected function group(): string
    {
        return 'customers';
    }

    public function create(User $user): bool
    {
        return $this->can($user, 'update');
    }
}
