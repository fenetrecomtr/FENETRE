<?php

namespace App\Models\Cms;

use App\Models\Cms\Concerns\HasSeo;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\PostCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Blog kategorisi: ad, slug ve açıklama dil başına JSON'dur. Bir dilde slug yoksa kategori o dilde yayımlanmaz. */
#[Fillable(['key', 'name', 'slug', 'description', 'sort_order', 'is_active'])]
#[UseFactory(PostCategoryFactory::class)]
class PostCategory extends Model
{
    /** @use HasFactory<PostCategoryFactory> */
    use BumpsSeoEpoch, HasCleanTranslations, HasFactory, HasPublicId, HasSeo, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'cms_post_categories';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['key', 'name', 'slug', 'sort_order', 'is_active'];

    /** @var list<string> */
    public array $translatable = ['name', 'slug', 'description'];

    /** @return list<string> */
    protected static function rawActivityAttributes(): array
    {
        return ['name', 'slug'];
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'category_id');
    }
}
