<?php

namespace App\Policies;

/** İrtibat kişileri: müşterinin düzenlenmesinin parçasıdır, ayrı izni yoktur. */
class CustomerContactPolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'update',
        'delete' => 'update',
        'deleteAny' => 'update',
    ];

    protected function group(): string
    {
        return 'customers';
    }
}
