<?php

namespace App\Models;

use App\Enums\Billing\GrantSource;
use App\Enums\Licensing\ModuleGrantEffect;
use App\Models\Billing\OrderItem;
use App\Models\Billing\SubscriptionItem;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Database\Factories\LicenseModuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Lisans başına modül istisnası: plana ek (`grant`) ya da plandan çıkarılan (`deny`) modül.
 * Bir lisans+modül çifti için tek satır bulunur; değişiklik geçmişi etkinlik günlüğündedir.
 *
 * @property ModuleGrantEffect $effect
 * @property GrantSource $source Yetkinin kaynağı (elle, satın alma, deneme, iyi niyet, plan).
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 */
#[Fillable(['license_id', 'module_id', 'effect', 'reason', 'source', 'subscription_item_id', 'order_item_id', 'starts_at', 'expires_at'])]
class LicenseModule extends Model
{
    /** @use HasFactory<LicenseModuleFactory> */
    use HasFactory, LogsModelActivity, TracksAuthors;

    protected static string $activityLogName = 'licensing';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['license_id', 'module_id', 'effect', 'reason', 'source', 'subscription_item_id', 'order_item_id', 'starts_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'effect' => ModuleGrantEffect::class,
            'source' => GrantSource::class,
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<License, $this> */
    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return BelongsTo<SubscriptionItem, $this> Yetkiyi doğuran abonelik kalemi (satın alma). */
    public function subscriptionItem(): BelongsTo
    {
        return $this->belongsTo(SubscriptionItem::class);
    }

    /** @return BelongsTo<OrderItem, $this> Yetkiyi doğuran sipariş kalemi (satın alma). */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** Kayıt şu anda geçerli mi? (başlangıç geçmişte/boş, bitiş gelecekte/boş) */
    public function isInEffect(): bool
    {
        return ($this->starts_at === null || $this->starts_at->lte(now()))
            && ($this->expires_at === null || $this->expires_at->gt(now()));
    }
}
