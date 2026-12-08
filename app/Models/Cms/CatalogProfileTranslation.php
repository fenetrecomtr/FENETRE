<?php

namespace App\Models\Cms;

use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\CatalogProfileTranslationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Katalog profilinin tek dildeki içeriği: slug, başlık, özellik listesi ve bloklar.
 *
 * @property array<int, mixed>|null $features Panelden girilen özellik satırları (başlık + metin)
 */
#[Fillable(['locale', 'slug', 'headline', 'tagline', 'summary', 'blocks', 'features', 'status', 'published_at', 'scheduled_at', 'content_updated_at'])]
#[UseFactory(CatalogProfileTranslationFactory::class)]
class CatalogProfileTranslation extends ContentTranslation
{
    /** @use HasFactory<CatalogProfileTranslationFactory> */
    use BumpsSeoEpoch, HasFactory, LogsModelActivity, TracksAuthors;

    protected $table = 'cms_catalog_profile_translations';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['locale', 'slug', 'headline', 'status', 'published_at', 'scheduled_at'];

    protected $attributes = ['blocks' => '[]', 'status' => 'draft'];

    protected function casts(): array
    {
        return ['features' => 'array'];
    }

    /** @return BelongsTo<CatalogProfile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(CatalogProfile::class, 'profile_id');
    }

    public static function contentRelation(): string
    {
        return 'profile';
    }

    public function content(): Model&PublishableContent
    {
        return $this->profile;
    }

    public function displayTitle(): string
    {
        return $this->headline;
    }

    public function contentSlug(): string
    {
        return $this->slug;
    }

    public static function snapshotAttributes(): array
    {
        return ['slug', 'headline', 'tagline', 'summary', 'blocks', 'features'];
    }
}
