<?php

namespace App\Models\Billing;

use App\Enums\Billing\ItemKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hedefli kuponun uygulandığı plan veya modül. Polimorfik bağ: join yok, servis hedefi kimlikle yükler.
 *
 * @property ItemKind $target_type
 * @property int $target_id
 */
#[Fillable(['target_type', 'target_id'])]
class CouponTarget extends Model
{
    protected function casts(): array
    {
        return ['target_type' => ItemKind::class];
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
