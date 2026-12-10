<?php

namespace App\Models\Billing;

use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Models\Billing\Concerns\PreventsDeletion;
use App\Models\Module;
use App\Models\Plan;
use Carbon\CarbonImmutable;
use Database\Factories\Billing\SubscriptionItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aboneliğin plan veya modül kalemi. `unit_amount` satın alma anında dondurulan net birim fiyattır;
 * katalog fiyatı değişse bu değişmez (yeniden fiyatlama `pending_unit_amount` ile bildirimli yapılır).
 *
 * @property ItemKind $kind
 * @property ItemStatus $status
 * @property string $unit_amount
 * @property string|null $pending_unit_amount
 * @property CarbonImmutable|null $pending_effective_at
 * @property CarbonImmutable $added_at
 */
class SubscriptionItem extends Model
{
    /** @use HasFactory<SubscriptionItemFactory> */
    use HasFactory;

    use PreventsDeletion;

    protected function casts(): array
    {
        return [
            'kind' => ItemKind::class,
            'status' => ItemStatus::class,
            'unit_amount' => 'decimal:4',
            'pending_unit_amount' => 'decimal:4',
            'pending_effective_at' => 'immutable_datetime',
            'added_at' => 'immutable_datetime',
            'removal_at' => 'immutable_datetime',
            'removed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        // Kalem fiyatı dondurulmuştur; plan sonradan çöp kutusuna taşınsa da geçmiş kalem okunabilir kalır.
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class)->withTrashed();
    }
}
