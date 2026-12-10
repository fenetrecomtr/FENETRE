<?php

namespace App\Models\Cms;

use App\Enums\Cms\BlockSet;
use App\Enums\Cms\PageKind;
use App\Models\Cms\Concerns\HasContentTranslations;
use App\Models\Cms\Concerns\HasSeo;
use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Site\Exceptions\ProtectedContentException;
use App\Support\Seo\Concerns\BumpsSeoEpoch;
use Database\Factories\Cms\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

/**
 * Genel site sayfası: dil bağımsız kabuk. Başlık, slug ve bloklar dil başına `PageTranslation` satırındadır.
 * Sistem sayfalarının (`home`, `pricing`...) anahtarı ve türü değişmez, silinemez.
 *
 * @property PageKind $kind
 * @property string|null $key
 * @property int|null $parent_id
 * @property bool $is_system
 */
#[Fillable(['key', 'kind', 'parent_id', 'template', 'sort_order', 'noindex_default'])]
#[UseFactory(PageFactory::class)]
class Page extends Model implements PublishableContent
{
    /** @use HasFactory<PageFactory> */
    use BumpsSeoEpoch, HasContentTranslations, HasFactory, HasPublicId, HasSeo, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'cms_pages';

    protected static string $activityLogName = 'cms';

    /** @var list<string> */
    protected static array $activityLogAttributes = ['key', 'kind', 'parent_id', 'template', 'sort_order', 'noindex_default'];

    protected $attributes = ['template' => 'default', 'sort_order' => 0];

    protected function casts(): array
    {
        return [
            'kind' => PageKind::class,
            'is_system' => 'boolean',
            'noindex_default' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            $page->guardSystemIdentity();
            $page->guardHierarchy();
            $page->is_system = $page->kind->isSystem();
            $page->key ??= $page->is_system ? $page->kind->value : null;
        });

        static::deleting(function (Page $page): void {
            if ($page->is_system) {
                throw new ProtectedContentException(__('cms.errors.system_page_protected'));
            }
        });
    }

    /** @return BelongsTo<Page, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Page, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    /** @return HasMany<PageTranslation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(PageTranslation::class, 'page_id');
    }

    public function isUnavailable(): bool
    {
        return $this->trashed();
    }

    /** Yönetim adresindeki üst/alt sayfa ayracı (bkz. `UsesSlugRouteKey`). */
    public const ROUTE_KEY_SEPARATOR = '--';

    /**
     * Yönetim adresi anahtarı: kökten kendisine varsayılan dildeki slug'lar (`hizmetlerimiz--web-hizmetleri`).
     * Varsayılan dilde çevirisi olmayan sayfa `p{id}` ile anılır.
     */
    public function getAdminRouteKeyAttribute(): string
    {
        return implode(self::ROUTE_KEY_SEPARATOR, array_map(
            function (Page $page): string {
                $translation = $page->translations->firstWhere('locale', config('locales.default'));

                return $translation instanceof PageTranslation && filled($translation->slug) ? $translation->slug : 'p'.$page->getKey();
            },
            $this->lineage(),
        ));
    }

    /** Adres üretiminde (ör. `PageResource::getUrl('edit', ['record' => $page])`) ULID yerine okunur anahtar kullanılır. */
    public function getRouteKey(): string
    {
        return $this->admin_route_key;
    }

    /** Sayfanın hiyerarşideki derinliği (kök sayfa = 1). */
    public function depth(): int
    {
        $depth = 1;
        $seen = [$this->getKey()];

        for ($parent = $this->loadMissing('parent')->parent; $parent !== null && ! in_array($parent->getKey(), $seen, true); $parent = $parent->loadMissing('parent')->parent) {
            $seen[] = $parent->getKey();
            $depth++;
        }

        return $depth;
    }

    /**
     * Kökten kendisine kadar zincir (kendisi dahil).
     *
     * @return list<Page>
     */
    public function lineage(): array
    {
        $chain = [$this];
        $seen = [$this->getKey()];

        for ($parent = $this->loadMissing('parent')->parent; $parent !== null && ! in_array($parent->getKey(), $seen, true); $parent = $parent->loadMissing('parent')->parent) {
            array_unshift($chain, $parent);
            $seen[] = $parent->getKey();
        }

        return $chain;
    }

    /** Sistem sayfasında tür ve anahtar bir kez atandıktan sonra değişemez. */
    private function guardSystemIdentity(): void
    {
        if (! $this->exists || ! $this->getOriginal('is_system')) {
            return;
        }

        if ($this->isDirty(['key', 'kind'])) {
            throw new ProtectedContentException(__('cms.errors.system_page_protected'));
        }
    }

    /** Üst sayfa kendisi/torunu olamaz; derinlik sınırı aşılamaz. */
    private function guardHierarchy(): void
    {
        if ($this->parent_id === null || ($this->exists && ! $this->isDirty('parent_id'))) {
            return;
        }

        if ($this->exists && (int) $this->parent_id === $this->getKey()) {
            throw new InvalidArgumentException(__('cms.errors.page_parent_cycle'));
        }

        $parent = self::query()->find($this->parent_id);
        $ancestorIds = $parent === null ? [] : array_map(fn (Page $page): int => $page->getKey(), $parent->lineage());

        if ($this->exists && in_array($this->getKey(), $ancestorIds, true)) {
            throw new InvalidArgumentException(__('cms.errors.page_parent_cycle'));
        }

        // Taşınan sayfanın kendi alt ağacı da yeni konumda sınırı aşmamalı: sayfanın seviyesi + alt ağaç yüksekliği.
        $maxDepth = (int) config('site.max_page_depth');
        $subtreeHeight = $this->exists ? $this->subtreeHeight($maxDepth) : 0;

        if (count($ancestorIds) + 1 + $subtreeHeight > $maxDepth) {
            throw new InvalidArgumentException(__('cms.errors.page_depth', ['max' => config('site.max_page_depth')]));
        }
    }

    /** Sayfanın altındaki seviye sayısı (çocuksuz 0); `$limit` seviyeden öteye bakılmaz. */
    public function subtreeHeight(int $limit): int
    {
        $height = 0;
        $levelIds = [$this->getKey()];

        while ($height < $limit) {
            $levelIds = self::query()->whereIn('parent_id', $levelIds)->pluck('id')->all();

            if ($levelIds === []) {
                break;
            }

            $height++;
        }

        return $height;
    }

    public function blockSet(): BlockSet
    {
        return BlockSet::forPageKind($this->kind);
    }
}
