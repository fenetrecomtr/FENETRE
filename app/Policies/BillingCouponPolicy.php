<?php

namespace App\Policies;

use App\Models\Billing\Coupon;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Kuponlar: kullanılmış kupon silinemez (kullanım kaydı yaşar); yalnız hiç kullanılmamış kupon silinebilir.
 * Liste sorgusu `redemptions_exists` yükler; böylece satır başına ek sorgu çalışmaz. */
class BillingCouponPolicy extends PermissionPolicy
{
    use ImmutableRecordRules;

    protected function group(): string
    {
        return 'coupons';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Coupon && ! ($record->getAttribute('redemptions_exists') ?? $record->redemptions()->exists()) && $this->can($user, 'delete');
    }
}
