<?php

namespace App\Policies;

/** Kupon kullanımları: kupon görüntüleme iznine bağlı, salt okunur. */
class BillingCouponRedemptionPolicy extends ReadOnlyPermissionPolicy
{
    protected function group(): string
    {
        return 'coupons';
    }
}
