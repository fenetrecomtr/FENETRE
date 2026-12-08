<?php

namespace App\Models\Billing;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sabit tutarlı kuponun bir para birimindeki indirim tutarı. Tanımsız para biriminde kupon uygulanmaz.
 *
 * @property string $amount_off
 */
#[Fillable(['currency', 'amount_off'])]
class CouponAmount extends Model
{
    protected function casts(): array
    {
        return ['amount_off' => 'decimal:4'];
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
