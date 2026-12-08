<?php

namespace App\Models\Billing;

use App\Enums\Billing\ItemKind;
use App\Enums\BillingPeriod;
use App\Models\Billing\Exceptions\ImmutableRecord;
use App\Models\Module;
use App\Models\Plan;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sipariş kalemi. Kalem tutarları yalnız sipariş sepet aşamasındayken yazılır/değişir;
 * sonrasında yalnız karşılama izleme alanları (`fulfilled_at`, `subscription_item_id`) güncellenir.
 *
 * @property ItemKind $kind
 * @property BillingPeriod $billing_period
 * @property string $unit_amount
 * @property string $discount_amount
 * @property string $net_amount
 * @property string $tax_rate
 * @property string $tax_amount
 * @property string $total
 * @property CarbonImmutable|null $period_start
 * @property CarbonImmutable|null $period_end
 */
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /** Sipariş sepet aşamasından çıktıktan sonra yazılabilen tek alanlar. */
    private const POST_CART_WRITABLE = ['fulfilled_at', 'subscription_item_id', 'updated_at'];

    protected static function booted(): void
    {
        static::creating(function (self $item): void {
            if (! $item->order()->first()?->status->isDraftingItems()) {
                throw ImmutableRecord::columns($item, ['order_id']);
            }
        });

        static::updating(function (self $item): void {
            if ($item->order()->first()?->status->isDraftingItems()) {
                return;
            }

            $violations = array_values(array_diff(array_keys($item->getDirty()), self::POST_CART_WRITABLE));

            if ($violations !== []) {
                throw ImmutableRecord::columns($item, $violations);
            }
        });

        static::deleting(function (self $item): void {
            if (! $item->order()->first()?->status->isDraftingItems()) {
                throw ImmutableRecord::deletion($item);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'kind' => ItemKind::class,
            'billing_period' => BillingPeriod::class,
            'unit_amount' => 'decimal:4',
            'discount_amount' => 'decimal:4',
            'net_amount' => 'decimal:4',
            'tax_rate' => 'decimal:4',
            'tax_amount' => 'decimal:4',
            'total' => 'decimal:4',
            'period_start' => 'immutable_datetime',
            'period_end' => 'immutable_datetime',
            'fulfilled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
