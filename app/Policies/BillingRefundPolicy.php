<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** İadeler: yalnız görüntülenir; iade başlatma `payments.refund` iznine bağlı ödeme eylemidir. */
class BillingRefundPolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'refunds';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }
}
