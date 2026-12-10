<?php

namespace App\Site\Seo\JsonLd;

use App\Site\Routing\SiteUrlGenerator;
use App\Support\Seo\Data\ResolvedSeo;
use App\Support\Seo\JsonLd\Builders\BreadcrumbListBuilder;
use App\Support\Seo\JsonLd\Builders\OrganizationBuilder;
use App\Support\Seo\JsonLd\Builders\WebPageBuilder;
use App\Support\Seo\JsonLd\Builders\WebSiteBuilder;
use App\Support\Seo\JsonLd\JsonLdGraph;
use App\Support\Seo\SiteIdentity;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Route;

/**
 * Genel site sayfasının tek `@graph` yapısal veri belgesini kurar. Her sayfa aynı çekirdeği taşır:
 * Organization, WebSite (+ site içi arama için `SearchAction`), sayfa düğümü (WebPage/ContactPage/AboutPage/CollectionPage)
 * ve BreadcrumbList. Türe özgü düğümler (BlogPosting, Product/Offer, FAQPage, LocalBusiness, ItemList...) çağıran
 * tarafından `$nodes` ile verilir ve `@id` ile birleştirilir; böylece aynı varlık iki kez yazılmaz.
 */
final class SiteJsonLdFactory
{
    /** Arama adresindeki schema.org yer tutucusu. */
    private const SEARCH_TERM = '{search_term_string}';

    /** `#webpage` düğümünün alabileceği schema.org türleri; diğerleri (BlogPosting, Product...) kendi düğümlerinde yazılır. */
    private const WEB_PAGE_TYPES = ['WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'FAQPage', 'ProfilePage', 'ItemPage'];

    public function __construct(
        private readonly SiteIdentity $identity,
        private readonly SiteUrlGenerator $urls,
    ) {}

    /**
     * @param  string  $schemaType  Sayfa düğümünün schema.org türü (`WebPage`, `ContactPage`, `AboutPage`...); WebPage ailesi dışındaki değer `WebPage`'e indirilir.
     * @param  list<array<string, mixed>>  $nodes  Sayfaya özgü yapısal veri düğümleri.
     */
    public function graph(ResolvedSeo $seo, string $locale, string $schemaType = 'WebPage', ?CarbonInterface $lastModified = null, array $nodes = []): JsonLdGraph
    {
        return (new JsonLdGraph)
            ->add((new OrganizationBuilder($this->identity))->build())
            ->add((new WebSiteBuilder($this->identity, $locale, $this->searchUrlTemplate($locale)))->build())
            ->add((new WebPageBuilder($this->identity, $seo, $locale, in_array($schemaType, self::WEB_PAGE_TYPES, true) ? $schemaType : 'WebPage', dateModified: $lastModified?->toIso8601String()))->build())
            ->add((new BreadcrumbListBuilder($seo->canonicalUrl, $seo->breadcrumbs))->build())
            ->addMany(array_map(fn (array $node): array => $this->completed($node, $seo), $nodes));
    }

    /**
     * Yazı düğümünü tamamlar: görsel yoksa sayfanın paylaşım görseline (içerik görseli ya da site varsayılanı),
     * yazar yoksa yayıncı kuruluşa düşer; böylece Article zorunlu alanları `image` ve `author` yazarsız ve kapak
     * görselsiz yazıda da dolu olur. Site görseli de yoksa alan boş kalır.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function completed(array $node, ResolvedSeo $seo): array
    {
        $isArticle = array_intersect((array) ($node['@type'] ?? []), ['BlogPosting', 'Article', 'NewsArticle']) !== [];
        $image = $seo->og['image']['url'] ?? null;

        if ($isArticle && blank($node['image'] ?? null) && $image !== null) {
            $node['image'] = [$image];
        }

        if ($isArticle && blank($node['author'] ?? null)) {
            $node['author'] = ['@type' => 'Organization', '@id' => $this->identity->url('#organization'), 'name' => $this->identity->name(), 'url' => $this->identity->url('/')];
        }

        return $node;
    }

    /** Site araması yoksa (rota kayıtlı değilse) SearchAction hiç yazılmaz. */
    private function searchUrlTemplate(string $locale): ?string
    {
        return Route::has('site.search')
            ? $this->identity->url($this->urls->route('site.search', $locale)).'?q='.self::SEARCH_TERM
            : null;
    }
}
