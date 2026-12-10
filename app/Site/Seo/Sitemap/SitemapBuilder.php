<?php

namespace App\Site\Seo\Sitemap;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Author;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\PostCategory;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\SeoMeta;
use App\Models\Cms\SiteRoute;
use App\Models\Cms\Tag;
use App\Site\Blog\CoverImages;
use App\Site\Catalog\FeatureMatrix;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SiteIdentity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Site haritasının veri kaynağı: yol dizinindeki (`site_routes`) güncel, yani yayımlı adresleri dile ve kaynağa göre
 * süzer, her adrese gerçek son değişiklik anını, dil karşılıklarını (hreflang + `x-default`) ve görselleri ekler.
 *
 * Hariç tutulanlar: arama motorlarına kapalı (`robots_index=false`), haritadan çıkarılmış (`sitemap_include=false`),
 * kanonik adresi başka bir sayfa olan, yardımcı sayfalar (arama, 404), verisi olmayan karşılaştırma sayfası, içeriği az
 * (`thin`) etiket/yazar sayfaları ve yazısı olmayan kategoriler (sayfaları da dizine kapalıdır).
 * Site geneli `noindex_site` açıksa harita boştur.
 */
final class SitemapBuilder
{
    /** Bir harita dosyasındaki en çok adres (protokol sınırı 50.000; okunur parçalar için daha düşük). */
    public const CHUNK_SIZE = 5000;

    /** @var array<string, list<SitemapEntry>> */
    private array $memo = [];

    /** @var array<string, bool> `{kayıt}|{dil}` => içeriği az mı (yalnız etiket/yazar kaynağında dolu; yapı sırasında). */
    private array $thin = [];

    /** @var array<int, Media> Haritadaki SEO satırlarının paylaşım görselleri (kimliğe göre, tek sorguda yüklenir). */
    private array $ogMedia = [];

    public function __construct(
        private readonly SiteIdentity $identity,
        private readonly SiteSettings $settings,
        private readonly CoverImages $covers,
        private readonly SiteUrlPolicy $policy,
        private readonly FeatureMatrix $matrix,
    ) {}

    /**
     * Dolu harita dosyaları (dil + kaynak + parça numarası).
     *
     * @return list<array{locale: string, source: SitemapSource, number: int, count: int, lastmod: ?CarbonInterface}>
     */
    public function parts(): array
    {
        $parts = [];

        foreach ($this->identity->locales() as $locale) {
            foreach (SitemapSource::cases() as $source) {
                foreach (array_chunk($this->entries($locale, $source), self::CHUNK_SIZE) as $index => $chunk) {
                    $parts[] = [
                        'locale' => $locale,
                        'source' => $source,
                        'number' => $index + 1,
                        'count' => count($chunk),
                        'lastmod' => $this->latest($chunk),
                    ];
                }
            }
        }

        return $parts;
    }

    /**
     * Tek harita dosyasının adresleri; dosya yoksa boş.
     *
     * @return list<SitemapEntry>
     */
    public function part(string $locale, SitemapSource $source, int $number): array
    {
        return array_chunk($this->entries($locale, $source), self::CHUNK_SIZE)[$number - 1] ?? [];
    }

    /**
     * Dil ve kaynak için tüm adresler, yola göre sıralı.
     *
     * @return list<SitemapEntry>
     */
    public function entries(string $locale, SitemapSource $source): array
    {
        if ($this->identity->seo->noindex_site || ! in_array($locale, $this->identity->locales(), true)) {
            return [];
        }

        return $this->memo[$locale.'/'.$source->value] ??= $this->build($locale, $source);
    }

    /** @param  list<SitemapEntry>  $entries */
    private function latest(array $entries): ?CarbonInterface
    {
        $dates = array_filter(array_map(fn (SitemapEntry $entry): ?CarbonInterface => $entry->lastmod, $entries));

        return $dates === [] ? null : collect($dates)->max();
    }

    /** @return list<SitemapEntry> */
    private function build(string $locale, SitemapSource $source): array
    {
        $routes = SiteRoute::query()
            ->where('routable_type', $source->morphAlias())
            ->where('is_current', true)
            ->get()
            ->groupBy('routable_id');

        if ($routes->isEmpty()) {
            return [];
        }

        $ids = array_values($routes->keys()->all());
        $models = $source->modelClass()::query()->whereIn('id', $ids)->get()->keyBy('id');
        $this->thin = $this->thinPages($source, $ids, array_values($routes->flatten()->map(fn (SiteRoute $route): string => $route->locale)->unique()->all()));
        $seo = SeoMeta::query()->where('seoable_type', $source->morphAlias())->whereIn('seoable_id', $ids)->get()
            ->keyBy(fn (SeoMeta $row): string => $row->seoable_id.'|'.$row->locale);
        $mediaIds = $seo->pluck('og_image_media_id')->filter()->unique()->all();
        $this->ogMedia = $mediaIds === [] ? [] : Media::query()->whereIn('id', $mediaIds)->get()->keyBy('id')->all();
        $translations = $this->translations($source, $ids);
        $urls = [];
        $eligible = [];

        foreach ($routes as $id => $rows) {
            foreach ($rows as $route) {
                $url = $this->identity->url($this->policy->path($route->locale, $route->path));
                $urls[$id][$route->locale] = $url;
                $eligible[$id][$route->locale] = $models->has($id)
                    && $this->isEligible($source, $models[$id], $route->locale, $seo->get($id.'|'.$route->locale), $url);
            }
        }

        $covers = $source === SitemapSource::Post
            ? $this->covers->for(PostTranslation::query()->whereIn('post_id', $ids)->published()->where('locale', $locale)->get(), $locale)
            : [];
        $entries = [];

        foreach ($routes as $id => $rows) {
            if (! ($eligible[$id][$locale] ?? false)) {
                continue;
            }

            $row = $seo->get($id.'|'.$locale);
            $translation = $translations->get($id.'|'.$locale);
            $cover = $translation === null ? null : ($covers[$translation->getKey()]['url'] ?? null);

            $entries[] = new SitemapEntry(
                loc: $urls[$id][$locale],
                lastmod: $translation === null ? $models[$id]->getAttribute('updated_at') : ($translation->content_updated_at ?? $translation->getAttribute('updated_at')),
                alternates: $this->alternates($id, $locale, $urls, $eligible, $seo),
                images: array_values(array_unique(array_filter([$this->ogImage($row), $cover]))),
                changefreq: $row?->sitemap_changefreq ?: null,
                priority: $row?->sitemap_priority !== null ? (string) $row->sitemap_priority : null,
            );
        }

        usort($entries, fn (SitemapEntry $a, SitemapEntry $b): int => strcmp($a->loc, $b->loc));

        return $entries;
    }

    /**
     * @param  list<int|string>  $ids
     * @return Collection<string, ContentTranslation> `{ana kayıt}|{dil}` anahtarlı yayımlı dil satırları.
     */
    private function translations(SitemapSource $source, array $ids): Collection
    {
        $translation = $source->translation();

        if ($translation === null) {
            return collect();
        }

        [$class, $foreignKey] = $translation;

        return $class::query()->whereIn($foreignKey, $ids)->published()->get()
            ->keyBy(fn (ContentTranslation $row): string => $row->getAttribute($foreignKey).'|'.$row->locale);
    }

    /** İçeriğin bu dil sürümü haritaya girer mi? */
    private function isEligible(SitemapSource $source, Model $model, string $locale, ?SeoMeta $seo, string $url): bool
    {
        if ($model instanceof Page && $model->kind->isUtility()) {
            return false;
        }

        if ($model instanceof Page && $model->kind === PageKind::Compare && ! $this->matrix->hasData()) {
            return false;
        }

        $indexable = $seo === null
            ? ! ($model instanceof Page && $model->noindex_default)
            : $seo->robots_index && $seo->sitemap_include;

        if (! $indexable) {
            return false;
        }

        // Kanonik adresi başka bir sayfaya işaret eden sayfa haritada yer almaz.
        if ($seo !== null && filled($seo->canonical_url) && rtrim($this->identity->url((string) $seo->canonical_url), '/') !== rtrim($url, '/')) {
            return false;
        }

        return ! ($this->thin[$model->getKey().'|'.$locale] ?? false);
    }

    /**
     * İçeriği `tag_min_posts_for_index` değerinden az etiket/yazar sayfaları ve yazısız kategoriler (ince sayfa). Sayım dil
     * başına tek toplu sorguyla yapılır (kayıt başına sorgu yok).
     *
     * @param  list<int|string>  $ids
     * @param  list<string>  $locales
     * @return array<string, bool> `{kayıt}|{dil}` => ince mi.
     */
    private function thinPages(SitemapSource $source, array $ids, array $locales): array
    {
        $class = $source->modelClass();

        $minimum = match (true) {
            is_a($class, Tag::class, true), is_a($class, Author::class, true) => $this->settings->tag_min_posts_for_index,
            is_a($class, PostCategory::class, true) => 1,
            default => null,
        };

        if ($minimum === null) {
            return [];
        }

        $thin = [];

        foreach ($locales as $locale) {
            $published = fn ($translations) => $translations->published()->where('locale', $locale);

            $class::query()->whereIn('id', $ids)
                ->withCount(['posts as published_posts_count' => fn ($posts) => $posts->whereHas('translations', $published)])
                ->get()
                ->each(function (Model $model) use (&$thin, $locale, $minimum): void {
                    $thin[$model->getKey().'|'.$locale] = (int) $model->getAttribute('published_posts_count') < $minimum;
                });
        }

        return $thin;
    }

    /**
     * hreflang kümesi: yalnız haritaya girebilen ve kümeden çıkarılmamış sürümler; karşılıklılık için kendisi de yer alır.
     *
     * @param  array<int, array<string, string>>  $urls
     * @param  array<int, array<string, bool>>  $eligible
     * @param  Collection<string, SeoMeta>  $seo
     * @return array<string, string>
     */
    private function alternates(int $id, string $locale, array $urls, array $eligible, Collection $seo): array
    {
        $alternates = [];

        foreach ($urls[$id] as $other => $url) {
            if (($eligible[$id][$other] ?? false) && ! $seo->get($id.'|'.$other)?->hreflang_exclude) {
                $alternates[$other] = $url;
            }
        }

        if (count($alternates) < 2 || ! isset($alternates[$locale])) {
            return [];
        }

        if (isset($alternates[$this->identity->defaultLocale()])) {
            $alternates['x-default'] = $alternates[$this->identity->defaultLocale()];
        }

        return $alternates;
    }

    private function ogImage(?SeoMeta $seo): ?string
    {
        $media = $seo?->og_image_media_id === null ? null : ($this->ogMedia[$seo->og_image_media_id] ?? null);

        return $media === null ? null : $this->identity->url($media->getUrl());
    }
}
