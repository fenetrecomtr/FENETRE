<?php

namespace Tests\Feature\Site\Search;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Site\Search\SearchIndexer;
use Tests\Feature\Site\SiteFixtures;

/** Arama testlerinin veri kurucuları: yayımlı sayfa üretir ve dizini yayımlı içerikten kurar. */
final class SearchFixtures
{
    /**
     * Tek dilde yayımlı, başlığı ve gövdesi verilen serbest sayfa.
     */
    public static function page(string $locale, string $slug, string $title, string $body = '', ?PageKind $kind = null): Page
    {
        $blocks = $body === '' ? [] : [['type' => 'rich_text', 'data' => ['body' => '<p>'.$body.'</p>']]];

        return SiteFixtures::page($kind ?? PageKind::Standard, [$locale => $slug], $blocks, $title);
    }

    /** Tüm desteklenen dillerde yayımlı sistem arama sayfası (`/search/`, `/en/search/`...). */
    public static function searchPage(): Page
    {
        return SiteFixtures::everywhere(PageKind::Search, 'search');
    }

    /** Dizini yayımlı içerikten baştan kurar. */
    public static function index(): int
    {
        return app(SearchIndexer::class)->rebuild();
    }
}
