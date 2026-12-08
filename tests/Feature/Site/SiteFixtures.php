<?php

namespace Tests\Feature\Site;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Support\Seo\SiteIdentity;

/** Genel site testlerinin veri kurucuları: bloklu, dil başına yayımlı sayfalar. */
final class SiteFixtures
{
    /**
     * Yayımlı sayfa üretir.
     *
     * @param  array<string, string>  $slugs  Dil => slug.
     * @param  list<array<string, mixed>>  $blocks  Her dile yazılan blok listesi.
     */
    public static function page(PageKind $kind, array $slugs, array $blocks = [], ?string $title = null): Page
    {
        $page = Page::factory()->state(['kind' => $kind, 'key' => $kind->isSystem() ? $kind->value : null])->create();

        foreach ($slugs as $locale => $slug) {
            PageTranslation::factory()->locale($locale)->published()->state([
                'page_id' => $page->getKey(),
                'slug' => $slug,
                'title' => $title ?? ucfirst($slug).' '.$locale,
                'blocks' => $blocks,
            ])->create();
        }

        return $page->refresh();
    }

    /** Tüm desteklenen dillerde aynı slug ile yayımlı sayfa. */
    public static function everywhere(PageKind $kind, string $slug, array $blocks = []): Page
    {
        return self::page($kind, array_fill_keys(array_keys(config('locales.supported')), $slug), $blocks);
    }

    /** Mutlak adres (kanonik karşılaştırması için). */
    public static function url(string $path): string
    {
        return app(SiteIdentity::class)->url($path);
    }

    /**
     * Metindeki bağlantı etiketlerinden hreflang kümesini çıkarır.
     *
     * @return array<string, string> hreflang => adres
     */
    public static function hreflangs(string $html): array
    {
        preg_match_all('#<link rel="alternate" hreflang="([^"]+)" href="([^"]+)">#', $html, $matches, PREG_SET_ORDER);

        return array_column($matches, 2, 1);
    }

    public static function canonical(string $html): ?string
    {
        return preg_match('#<link rel="canonical" href="([^"]+)">#', $html, $match) === 1 ? $match[1] : null;
    }

    public static function h1Count(string $html): int
    {
        return preg_match_all('#<h1[\s>]#', $html);
    }
}
