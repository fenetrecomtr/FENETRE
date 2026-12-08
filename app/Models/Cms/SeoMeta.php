<?php

namespace App\Models\Cms;

use App\Models\Concerns\TracksAuthors;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Bir içeriğin tek dildeki SEO alanları (başlık, açıklama, robots, sosyal kartlar, yapısal veri). */
#[Fillable([
    'locale', 'title', 'description', 'canonical_url', 'focus_keyword', 'secondary_keywords',
    'robots_index', 'robots_follow', 'robots_extra', 'og_title', 'og_description', 'og_type',
    'og_image_media_id', 'og_image_alt', 'twitter_card', 'twitter_title', 'twitter_description',
    'breadcrumb_title', 'sitemap_include', 'sitemap_priority', 'sitemap_changefreq', 'schema_type',
    'schema_overrides', 'schema_custom_jsonld', 'hreflang_exclude', 'index_now_pinged_at',
])]
class SeoMeta extends Model
{
    use BumpsSeoEpoch, TracksAuthors;

    protected $table = 'seo_meta';

    protected function casts(): array
    {
        return [
            'secondary_keywords' => 'array',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
            'robots_extra' => 'array',
            'sitemap_include' => 'boolean',
            'sitemap_priority' => 'decimal:1',
            'schema_overrides' => 'array',
            'hreflang_exclude' => 'boolean',
            'index_now_pinged_at' => 'datetime',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }
}
