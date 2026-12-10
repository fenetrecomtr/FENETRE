<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Kayıtlı ödeme yöntemleri: yöneticiler yalnız görüntüler (kart bilgisi müşteri tarafından barındırılan sayfada girilir). */
class BillingPaymentMethodPolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'customers';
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
