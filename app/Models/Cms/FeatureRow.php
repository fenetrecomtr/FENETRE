<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Module;
use App\Models\Plan;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\FeatureRowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Karşılaştırma tablosu satırı. Bir modüle bağlıysa hücre değerleri katalogdaki plan-modül ilişkisinden türer
 * (elle değer girilmez); aksi halde plan başına Evet/Hayır/Metin değeri tutulur.
 */
#[Fillable(['group_id', 'module_id', 'label', 'hint', 'sort_order', 'is_active'])]
#[UseFactory(FeatureRowFactory::class)]
class FeatureRow extends Model
{
    /** @use HasFactory<FeatureRowFactory> */
    use BumpsSeoEpoch, HasCleanTranslations, HasFactory, LogsModelActivity;

    protected $table = 'cms_feature_rows';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['group_id', 'module_id', 'label', 'sort_order', 'is_active'];

    /** @var list<string> */
    public array $translatable = ['label', 'hint'];

    /** @return list<string> */
    protected static function rawActivityAttributes(): array
    {
        return ['label'];
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<FeatureGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(FeatureGroup::class, 'group_id');
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return BelongsToMany<Plan, $this, FeatureRowPlan> */
    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class, 'cms_feature_row_plan', 'row_id', 'plan_id')
            ->using(FeatureRowPlan::class)
            ->withPivot(['value_kind', 'value_text']);
    }
}
