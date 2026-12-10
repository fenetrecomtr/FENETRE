<?php

namespace App\Policies;

/** Faturalama profili müşteri kaydının parçasıdır: müşteri izinleriyle yönetilir, silinmez. */
class BillingProfilePolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected array $actions = ['create' => 'update'];

    protected function group(): string
    {
        return 'customers';
    }
}
