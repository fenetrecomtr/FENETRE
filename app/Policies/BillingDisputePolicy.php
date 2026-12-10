<?php

namespace App\Policies;

/** Ödeme itirazları: görüntüleme ve (elle açma/kanıt notu için) güncelleme. */
class BillingDisputePolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected array $actions = ['create' => 'update'];

    protected function group(): string
    {
        return 'disputes';
    }
}
