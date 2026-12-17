<?php

namespace App\Models\Cms;

use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\FaqGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Sık sorulan soruların grubu; bloklar ve SSS sayfası grup anahtarıyla seçer. */
#[Fillable(['key', 'name', 'description', 'action_label', 'action_url', 'sort_order', 'is_active'])]
#[UseFactory(FaqGroupFactory::class)]
class FaqGroup extends Model
{
    /** @use HasFactory<FaqGroupFactory> */
    use BumpsSeoEpoch, HasCleanTranslations, HasFactory, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'cms_faq_groups';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['key', 'name', 'description', 'action_label', 'action_url', 'sort_order', 'is_active'];

    /** @var list<string> */
    public array $translatable = ['name', 'description', 'action_label', 'action_url'];

    /** @return list<string> */
    protected static function rawActivityAttributes(): array
    {
        return ['name', 'description', 'action_label', 'action_url'];
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<FaqItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(FaqItem::class, 'group_id')->orderBy('sort_order');
    }
}
