<?php

namespace App\Policies;

/** Modül fiyat satırları: modülün düzenlenmesinin parçasıdır. */
class ModulePricePolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'update',
        'delete' => 'update',
        'deleteAny' => 'update',
    ];

    protected function group(): string
    {
        return 'modules';
    }
}
