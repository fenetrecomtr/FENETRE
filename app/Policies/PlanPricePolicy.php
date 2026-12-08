<?php

namespace App\Policies;

/** Plan fiyat satırları: planın düzenlenmesinin parçasıdır. */
class PlanPricePolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'update',
        'delete' => 'update',
        'deleteAny' => 'update',
    ];

    protected function group(): string
    {
        return 'plans';
    }
}
