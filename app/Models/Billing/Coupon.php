<?php

namespace App\Models\Billing;

use App\Enums\Billing\CouponDuration;
use App\Enums\Billing\CouponScope;
use App\Enums\Billing\CouponType;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * İndirim kuponu: yüzde veya para birimi başına sabit tutar; süre, kullanım limiti ve hedef kalem kısıtları taşır.
 * Kullanılmış kupon fiziksel silinmez (politika yalnız hiç kullanılmamış kupona silme izni verir).
 *
 * @property CouponType $type
 * @property CouponDuration $duration
 * @property CouponScope $applies_to
 * @property string|null $percent_off
 * @property-read int|null $active_redemptions_count Aktif kullanım sayısı (withCount ile yüklenir)
 * @property CarbonImmutable|null $valid_from
 * @property CarbonImmutable|null $valid_until
 */
#[Fillable(['code', 'name', 'type', 'percent_off', 'duration', 'duration_cycles', 'applies_to', 'max_redemptions', 'max_per_customer', 'first_order_only', 'valid_from', 'valid_until', 'is_active', 'notes'])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    use HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected static string $activityLogName = 'billing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['code', 'name', 'type', 'percent_off', 'duration', 'duration_cycles', 'applies_to', 'max_redemptions', 'max_per_customer', 'first_order_only', 'valid_from', 'valid_until', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'duration' => CouponDuration::class,
            'applies_to' => CouponScope::class,
            'percent_off' => 'decimal:2',
            'first_order_only' => 'boolean',
            'is_active' => 'boolean',
            'valid_from' => 'immutable_datetime',
            'valid_until' => 'immutable_datetime',
        ];
    }

    /** Kod büyük harfe ve boşluksuz biçime normalize edilir; karşılaştırma büyük/küçük harf duyarsızdır. */
    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    protected function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = self::normalizeCode($value);
    }

    /** @return HasMany<CouponAmount, $this> */
    public function amounts(): HasMany
    {
        return $this->hasMany(CouponAmount::class);
    }

    /** @return HasMany<CouponTarget, $this> */
    public function targets(): HasMany
    {
        return $this->hasMany(CouponTarget::class);
    }

    /** @return HasMany<CouponRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }
}
