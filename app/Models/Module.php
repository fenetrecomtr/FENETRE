<?php

namespace App\Models;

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
 * Ayrı satılabilen ürün modülü (katalog kaydı).
 *
 * @property int $trial_days Ücretsiz deneme süresi (gün; 0 = deneme yok)
 * @property bool $is_purchasable Ödeme sayfasında satın alınabilir mi
 */
#[Fillable(['key', 'name', 'description', 'is_active', 'sort_order', 'trial_days', 'is_purchasable'])]
class Module extends Model
{
    use BumpsSeoEpoch, HasCleanTranslations, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected static string $activityLogName = 'catalog';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['key', 'name', 'description', 'is_active', 'sort_order', 'trial_days', 'is_purchasable'];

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
            'is_purchasable' => 'boolean',
            'trial_days' => 'integer',
        ];
    }

    /** @return HasMany<ModulePrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(ModulePrice::class);
    }

    /** @return BelongsToMany<Plan, $this> */
    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class);
    }

    /** @return HasMany<LicenseModule, $this> Lisans başına ek/çıkarılan modül kayıtları. */
    public function licenseGrants(): HasMany
    {
        return $this->hasMany(LicenseModule::class);
    }
}
