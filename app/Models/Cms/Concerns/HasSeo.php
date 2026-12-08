<?php

namespace App\Models\Cms\Concerns;

use App\Models\Cms\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * İçeriğe dil başına SEO satırı (`seo_meta`) bağlar. İçerik kalıcı silinince SEO satırları da silinir;
 * yumuşak silinen içerikte satırlar korunur ki geri yükleme SEO verisini kaybetmesin.
 */
trait HasSeo
{
    /** @var array<string, SeoMeta|null> İstek içinde dil başına okunmuş SEO satırı. */
    private array $seoCache = [];

    public static function bootHasSeo(): void
    {
        $purge = static fn (self $model) => $model->seo()->delete();

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::registerModelEvent('forceDeleted', $purge);

            return;
        }

        static::deleted($purge);
    }

    /** @return MorphMany<SeoMeta, $this> */
    public function seo(): MorphMany
    {
        return $this->morphMany(SeoMeta::class, 'seoable');
    }

    /** Verilen dilin SEO satırı; dil verilmezse etkin uygulama dili. */
    public function seoFor(?string $locale = null): ?SeoMeta
    {
        $locale ??= app()->getLocale();

        if (! array_key_exists($locale, $this->seoCache)) {
            $this->seoCache[$locale] = $this->seo()->where('locale', $locale)->first();
        }

        return $this->seoCache[$locale];
    }
}
