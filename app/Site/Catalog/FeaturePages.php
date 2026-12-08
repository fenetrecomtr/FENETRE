<?php

namespace App\Site\Catalog;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\SiteContext;
use App\Site\Seo\Markdown\MarkdownText;
use Illuminate\Support\HtmlString;

/**
 * Ürün merkezi (ERP/CRM) sayfasının "özellikler" bölümü: ürün sayfasının altındaki yayımlı özellik sayfalarının bağlantı listesi.
 * Yalnız o dilde yayımlı ve yol dizininde adresi olan özellik sayfaları yer alır; sıra panelde verilen sayfa sırasıdır.
 */
final class FeaturePages
{
    public function __construct(
        private readonly RoutePaths $routes,
        private readonly CatalogAssets $assets,
    ) {}

    /** Özellik listesi bölümü; listelenecek sayfa yoksa boş. */
    public function section(Page $hub, SiteContext $context): HtmlString
    {
        $items = $this->items($hub, $context->locale);

        if ($items === []) {
            return new HtmlString('');
        }

        return new HtmlString(view('site.catalog.sections.feature-pages', [
            'assets' => $this->assets->tags($context),
            'uid' => 'feature-pages',
            'items' => $items,
        ])->render());
    }

    /** Özellik listesinin Markdown karşılığı; listelenecek sayfa yoksa boş. */
    public function markdown(Page $hub, string $locale): string
    {
        $items = $this->items($hub, $locale);

        return $items === [] ? '' : MarkdownText::join([
            MarkdownText::heading(2, (string) __('site_catalog.hub.features_title', [], $locale)),
            MarkdownText::list(array_map(fn (array $item): string => MarkdownText::join([MarkdownText::link($item['title'], $item['href']), $item['description']], ': '), $items)),
        ]);
    }

    /** @return list<array{title: string, description: ?string, href: string}> */
    private function items(Page $hub, string $locale): array
    {
        $children = Page::query()
            ->where('parent_id', $hub->getKey())
            ->where('kind', PageKind::Feature->value)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($children->isEmpty()) {
            return [];
        }

        $ids = $children->pluck('id');
        $translations = PageTranslation::query()->published()->where('locale', $locale)->whereIn('page_id', $ids)->get()->keyBy('page_id');
        $paths = $this->routes->for($hub->getMorphClass(), $ids, $locale);
        $items = [];

        foreach ($children as $child) {
            $translation = $translations[$child->getKey()] ?? null;

            if ($translation instanceof PageTranslation && isset($paths[$child->getKey()])) {
                $items[] = ['title' => $translation->title, 'description' => filled($translation->summary) ? (string) $translation->summary : null, 'href' => $paths[$child->getKey()]];
            }
        }

        return $items;
    }
}
