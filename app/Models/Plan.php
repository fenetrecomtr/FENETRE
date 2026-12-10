<?php

namespace App\Models;

use App\Models\Billing\OrderItem;
use App\Models\Billing\SubscriptionItem;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satılan plan/paket: dahil modüller ve çok para birimli fiyat satırları.
 *
 * @property int $trial_days Ücretsiz deneme süresi (gün; 0 = deneme yok)
 * @property bool $is_purchasable Ödeme sayfasında satın alınabilir mi (kurumsal "teklif iste" planlar false)
 */
#[Fillable(['code', 'name', 'description', 'is_active', 'is_featured', 'sort_order', 'trial_days', 'is_purchasable'])]
class Plan extends Model
{
    use BumpsSeoEpoch, HasCleanTranslations, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected static string $activityLogName = 'catalog';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['code', 'name', 'description', 'is_active', 'is_featured', 'sort_order', 'trial_days', 'is_purchasable'];

    /** @return list<string> Çeviri JSON'u ham değeriyle kaydedilir. */
    protected static function rawActivityAttributes(): array
    {
        return ['name', 'description'];
    }

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_purchasable' => 'boolean',
            'trial_days' => 'integer',
        ];
    }

    /** @return HasMany<PlanPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    /** @return BelongsToMany<Module, $this> */
    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class);
    }

    /** @return HasMany<License, $this> */
    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    /** Plan bir lisansa, abonelik kalemine ya da sipariş kalemine bağlı mı? Bağlı plan silinemez (geçmiş kayıtlar plana dayanır). */
    public function isReferenced(): bool
    {
        return $this->licenses()->exists()
            || SubscriptionItem::query()->where('plan_id', $this->getKey())->exists()
            || OrderItem::query()->where('plan_id', $this->getKey())->exists();
    }
}
