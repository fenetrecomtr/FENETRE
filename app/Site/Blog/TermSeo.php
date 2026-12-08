<?php

namespace App\Site\Blog;

use App\Models\Cms\SeoMeta;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\SiteUrlGenerator;
use App\Support\Seo\Data\PageSeoInput;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Kategori, etiket ve yazar sayfalarının SEO girdisi. `ContentSeo` çeviri satırı olan içerikler (sayfa, yazı) içindir;
 * bu sınıf aynı panel alanlarını (`seo_meta`: başlık, açıklama, kanonik, robots, Open Graph, Twitter, hreflang, odak
 * anahtar kelime) çeviri satırı olmayan sınıflandırma kayıtları için aynı eşlemeyle girdiye çevirir. SEO değeri sabit
 * yazılmaz: panelde boş bırakılan alan `SeoResolver` zincirinden (şablon, site varsayılanı) tamamlanır.
 */
final class TermSeo
{
    public function __construct(private readonly SiteUrlGenerator $urls) {}

    /**
     * @param  Model  $term  `HasSeo` kullanan sınıflandırma kaydı (kategori, etiket, yazar).
     * @param  string  $path  Sayfanın kanonik site yolu (sayfalama hariç).
     * @param  string  $type  SEO şablon türü anahtarı.
     * @param  array<string, string>  $variables  Şablon değişkenleri (`title`, `excerpt`...).
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     * @param  bool  $thin  İçeriği yetersiz sayfa mı (az yazılı etiket, boş kategori): arama motorlarına kapatılır.
     */
    public function input(SiteContext $context, Model $term, string $path, string $type, array $variables, array $breadcrumbs, bool $thin = false): PageSeoInput
    {
        $locale = $context->locale;
        $seo = method_exists($term, 'seoFor') ? $term->seoFor($locale) : null;

        return new PageSeoInput(
            path: $path,
            locale: $locale,
            type: $type,
            title: $seo?->title,
            description: $seo?->description,
            canonicalUrl: $seo?->canonical_url,
            image: $this->ogImage($seo),
            imageAlt: $seo?->og_image_alt,
            ogType: $seo?->og_type,
            ogTitle: $seo?->og_title,
            ogDescription: $seo?->og_description,
            twitterCard: $seo?->twitter_card,
            twitterTitle: $seo?->twitter_title,
            twitterDescription: $seo?->twitter_description,
            noindex: $thin || ($seo !== null && ! $seo->robots_index),
            nofollow: $seo !== null && ! $seo->robots_follow,
            alternates: $this->hreflang($term, $locale),
            breadcrumbs: $breadcrumbs,
            variables: $variables,
            focusKeyword: $seo?->focus_keyword,
            page: $context->page(),
            robotsExtra: $this->robotsExtra($seo),
        );
    }

    /**
     * hreflang kümesi: yalnız sayfanın yayımda olduğu diller; bu dil kümeden çıkarılmışsa hiçbiri yazılmaz,
     * başka dillerden çıkarılanlar listeden düşer.
     *
     * @return array<string, string> Dil => site yolu.
     */
    private function hreflang(Model $term, string $current): array
    {
        $meta = fn (string $locale): ?SeoMeta => method_exists($term, 'seoFor') ? $term->seoFor($locale) : null;

        if ($meta($current)?->hreflang_exclude) {
            return [];
        }

        return array_filter($this->urls->alternates($term), fn (string $path, string $locale): bool => ! $meta($locale)?->hreflang_exclude, ARRAY_FILTER_USE_BOTH);
    }

    /** @return list<string> */
    private function robotsExtra(?SeoMeta $seo): array
    {
        $extra = $seo?->getAttribute('robots_extra');

        return is_array($extra) ? array_values(array_filter($extra, 'is_string')) : [];
    }

    private function ogImage(?SeoMeta $seo): ?string
    {
        $media = $seo?->og_image_media_id === null ? null : Media::query()->find($seo->og_image_media_id);

        return $media?->getUrl();
    }
}
