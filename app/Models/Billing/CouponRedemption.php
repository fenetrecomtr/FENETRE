<?php

namespace App\Models\Billing;

use App\Models\Billing\Concerns\GuardsColumns;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kuponun bir siparişte kullanımı. Satır silinmez; iptalde yalnız `released_at` yazılarak kullanım hakkı geri verilir.
 *
 * @property string $discount_amount
 * @property CarbonImmutable|null $released_at
 */
class CouponRedemption extends Model
{
    use GuardsColumns, PreventsDeletion;

    protected function casts(): array
    {
        return [
            'discount_amount' => 'decimal:4',
            'redeemed_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
        ];
    }

    /** @return list<string> Serbest bırakma dışındaki her alan oluşturulduktan sonra kilitlidir. */
    protected function lockedColumns(): array
    {
        return ['coupon_id', 'order_id', 'customer_id', 'subscription_id', 'currency', 'discount_amount', 'redeemed_at'];
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
