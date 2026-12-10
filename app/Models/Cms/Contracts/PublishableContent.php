<?php

namespace App\Models\Cms\Contracts;

use App\Enums\Cms\BlockSet;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\SeoMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Dil başına satırları ve yayın durumu olan içerik (sayfa, yazı, katalog profili).
 * Yayın akışı (`PublishingService`) bu sözleşme üzerinden üç türle de aynı şekilde çalışır.
 */
interface PublishableContent
{
    /** @return HasMany<covariant ContentTranslation, covariant Model> Dil başına içerik satırları. */
    public function translations(): HasMany;

    /** @return MorphMany<SeoMeta, covariant Model> Dil başına SEO satırları. */
    public function seo(): MorphMany;

    /** Verilen dilin içerik satırı; yoksa null. */
    public function translationFor(string $locale): ?ContentTranslation;

    /** İçerik silinmiş ya da pasif olduğu için hiçbir dilde yayımlanamıyorsa true. */
    public function isUnavailable(): bool;

    /** İçeriğin bloklarında kullanılabilen blok kümesi. */
    public function blockSet(): BlockSet;
}
