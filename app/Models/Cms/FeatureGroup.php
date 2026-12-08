<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\LogsModelActivity;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\FeatureGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Karşılaştırma tablosundaki özellik grubu (örn. "Satış ve Stok"). */
#[Fillable(['name', 'sort_order', 'is_active'])]
#[UseFactory(FeatureGroupFactory::class)]
class FeatureGroup extends Model
{
    /** @use HasFactory<FeatureGroupFactory> */
    use BumpsSeoEpoch, HasCleanTranslations, HasFactory, LogsModelActivity;

    protected $table = 'cms_feature_groups';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['name', 'sort_order', 'is_active'];

    /** @var list<string> */
    public array $translatable = ['name'];

    /** @return list<string> */
    protected static function rawActivityAttributes(): array
    {
        return ['name'];
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<FeatureRow, $this> */
    public function rows(): HasMany
    {
        return $this->hasMany(FeatureRow::class, 'group_id')->orderBy('sort_order');
    }
}
