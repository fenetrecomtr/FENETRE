<?php

namespace App\Policies;

/** Kurulumlar: eklemek ve düzenlemek müşteri düzenlemesidir; silmek müşteri silme iznini ister. */
class InstallationPolicy extends PermissionPolicy
{
    protected array $actions = [
        'create' => 'update',
    ];

    protected function group(): string
    {
        return 'customers';
    }
}
