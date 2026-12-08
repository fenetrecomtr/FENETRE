<?php

namespace App\Policies;

use App\Models\Billing\Coupon;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Kuponlar: kullanılmış kupon silinemez (kullanım kaydı yaşar); yalnız hiç kullanılmamış kupon silinebilir. */
class BillingCouponPolicy extends PermissionPolicy
{
    use BillingRecordRules;

    protected function group(): string
    {
        return 'coupons';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Coupon && ! $record->redemptions()->exists() && $this->can($user, 'delete');
    }
}
