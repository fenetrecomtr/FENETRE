<?php

namespace App\Site\Seo;

use App\Models\Cms\ContentTranslation;
use App\Models\Cms\SeoMeta;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\JsonLd\Builders\CustomJsonLdBuilder;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Panelde girilen içerik SEO'sunu (`seo_meta` satırı) sayfa SEO girdisine çevirir. SEO ile ilgili HER değer buradan
 * geçer: başlık, açıklama, kanonik, robots (index/follow/ek yönergeler), Open Graph, Twitter, hreflang kümesi,
 * paylaşım görseli, yapısal veri türü ve elle girilen JSON-LD. Sayfa işleyicileri bu sınıfı kullanır; kendi başlarına
 * SEO değeri üretmez ve sabit değer yazmaz. Boş alanlar `SeoResolver` zincirinden (şablon, site varsayılanı) tamamlanır.
 */
final class ContentSeo
{
    public function __construct(
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /**
     * @param  Model  $content  `HasSeo` ve `HasContentTranslations` kullanan içerik (sayfa, yazı, katalog profili).
     * @param  string  $type  SEO şablon türü anahtarı (`home`, `page`, `post`, `plan`, `module`...).
     * @param  array<string, string>  $variables  Şablon değişkenleri (`title`, `excerpt`...).
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     * @param  string|null  $image  Panelde görsel seçilmediyse kullanılacak içerik görseli (yol ya da adres).
     * @param  string|null  $path  İçerik dışı adresler için kendi yolu (örn. sayfalı liste); boşsa içeriğin yolu.
     * @param  bool  $noindex  İşleyicinin veri durumundan doğan kapatma (örn. boş tablo); panel ayarını yalnız sıkılaştırır.
     */
    public function input(
        SiteContext $context,
        Model $content,
        ContentTranslation $translation,
        string $type,
        array $variables = [],
        array $breadcrumbs = [],
        ?string $image = null,
        ?string $imageAlt = null,
        ?string $path = null,
        ?string $ogType = null,
        bool $noindex = false,
    ): PageSeoInput {
        $locale = $context->locale;
        $seo = $this->meta($content, $locale);
        $alternates = $this->urls->alternates($content);

        return new PageSeoInput(
            path: $path ?? $alternates[$locale] ?? $this->policy->path($locale, $context->path),
            locale: $locale,
            type: $type,
            title: $seo?->title,
            description: $seo?->description,
            canonicalUrl: $seo?->canonical_url,
            image: $this->ogImage($seo) ?? $image,
            imageAlt: $seo?->og_image_alt ?: $imageAlt,
            ogType: $seo?->og_type ?: $ogType,
            ogTitle: $seo?->og_title,
            ogDescription: $seo?->og_description,
            twitterCard: $seo?->twitter_card,
            twitterTitle: $seo?->twitter_title,
            twitterDescription: $seo?->twitter_description,
            noindex: $noindex || $context->preview || ! $this->indexable($content, $seo),
            nofollow: $seo !== null && ! $seo->robots_follow,
            alternates: $this->hreflang($content, $alternates, $locale),
            breadcrumbs: $breadcrumbs,
            variables: ['title' => $translation->displayTitle(), ...$variables],
            focusKeyword: $seo?->focus_keyword,
            page: $context->page(),
            robotsExtra: $this->robotsExtra($seo),
        );
    }

    /** Sayfa düğümünün schema.org türü: panelde seçilen tür, yoksa işleyicinin varsayılanı. */
    public function schemaType(Model $content, string $locale, string $default = 'WebPage'): string
    {
        return $this->meta($content, $locale)?->schema_type ?: $default;
    }

    /**
     * İşleyicinin düğümlerine panelde elle girilen JSON-LD düğümlerini ekler (geçersiz JSON/izinsiz `@context` atlanır).
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array<string, mixed>>
     */
    public function jsonLd(Model $content, string $locale, array $nodes = []): array
    {
        return [...$nodes, ...(new CustomJsonLdBuilder($this->meta($content, $locale)?->schema_custom_jsonld))->nodes()];
    }

    /**
     * Panelde seçilen ek robots yönergeleri (`noarchive`...).
     *
     * @return list<string>
     */
    private function robotsExtra(?SeoMeta $seo): array
    {
        $extra = $seo?->getAttribute('robots_extra');

        return is_array($extra) ? array_values(array_filter($extra, 'is_string')) : [];
    }

    private function meta(Model $content, string $locale): ?SeoMeta
    {
        return method_exists($content, 'seoFor') ? $content->seoFor($locale) : null;
    }

    /** Dizinlenebilir mi: SEO satırı varsa onun `robots_index` değeri; yoksa içeriğin `noindex_default` varsayılanı (site haritasıyla aynı kural). */
    private function indexable(Model $content, ?SeoMeta $seo): bool
    {
        return $seo === null ? ! (bool) $content->getAttribute('noindex_default') : $seo->robots_index;
    }

    private function ogImage(?SeoMeta $seo): ?string
    {
        $media = $seo?->og_image_media_id === null ? null : Media::query()->find($seo->og_image_media_id);

        return $media?->getUrl();
    }

    /**
     * hreflang kümesi: yalnız yayımlı diller; bu dil sürümü kümeden çıkarılmışsa (`hreflang_exclude`) hiçbiri yazılmaz,
     * başka dillerden çıkarılanlar listeden düşer (karşılıklılık korunur).
     *
     * @param  array<string, string>  $alternates
     * @return array<string, string>
     */
    private function hreflang(Model $content, array $alternates, string $current): array
    {
        if ($this->meta($content, $current)?->hreflang_exclude) {
            return [];
        }

        return array_filter($alternates, fn (string $path, string $locale): bool => ! $this->meta($content, $locale)?->hreflang_exclude, ARRAY_FILTER_USE_BOTH);
    }
}
