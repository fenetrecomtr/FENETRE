<?php

namespace App\Site\Catalog;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Blocks\BlockRegistry;
use App\Site\Blocks\BlockWindow;
use App\Site\Rendering\BlockRenderer;
use App\Site\Rendering\Breadcrumbs;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\ContentSeo;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Katalog sayfa işleyicilerinin ortak iskeleti: sayfa ve dil satırı çözümü, blok akışına katalog bloğu ekleme ve `SitePage`
 * kurulumu (genel sayfa şablonuyla). SEO, kanonik, hreflang ve yapısal veri değerlerinin tamamı panelden gelir (`ContentSeo`);
 * burada sabit SEO değeri yazılmaz. Sayfa türüne özgü kararlar (hangi blok zorunlu, ne eklenir) işleyicilerdedir.
 */
final class CatalogPageBuilder
{
    public function __construct(
        private readonly BlockRenderer $renderer,
        private readonly BlockRegistry $blocks,
        private readonly ContentSeo $seo,
        private readonly Breadcrumbs $breadcrumbs,
        private readonly SiteUrlGenerator $urls,
        private readonly BlockWindow $window,
    ) {}

    /** Bağlamın içeriği verilen türlerden birindeki sayfa mı? */
    public function supports(SiteContext $context, PageKind ...$kinds): bool
    {
        return $context->subject instanceof Page && in_array($context->subject->kind, $kinds, true);
    }

    /** Dildeki içerik satırı: yayımda olan; önizlemede taslak da. Yoksa 404. */
    public function translation(Page $page, SiteContext $context): PageTranslation
    {
        $translation = $context->preview ? $page->translationFor($context->locale) : $page->publishedTranslationFor($context->locale);

        if (! $translation instanceof PageTranslation) {
            throw new NotFoundHttpException;
        }

        return $translation;
    }

    /**
     * Çizilecek bloklar: pencere dışı bloklar akıştan düşer (önizleme hariç); katalog bloğu ekleme ve giriş kararı bunun üzerinden verilir.
     *
     * @param  array<int|string, mixed>  $blocks
     * @return list<array<string, mixed>>
     */
    public function visibleBlocks(array $blocks, SiteContext $context): array
    {
        return $this->window->forContext($blocks, $context);
    }

    /**
     * Sayfanın ilk bloğu çizilebilen bir `hero` mu? Öyleyse sayfanın tek H1'ini o üretir.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public function hasEntryBlock(array $blocks): bool
    {
        return ($blocks[0]['type'] ?? null) === 'hero' && $this->renderer->canRender('hero');
    }

    /**
     * Blok akışında verilen türde blok yoksa ekler: giriş bloğundan hemen sonra (`atStart`) ya da en sona.
     * Editörün koyduğu blok (kendi başlığı, sırası) her zaman önceliklidir; ekleme yalnız eksikliği tamamlar.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  array<string, mixed>  $data
     * @return array<int, array<string, mixed>>
     */
    public function withBlock(array $blocks, string $type, bool $atStart, array $data = []): array
    {
        if (collect($blocks)->contains(fn (array $block): bool => ($block['type'] ?? null) === $type)) {
            return $blocks;
        }

        $block = ['type' => $type, 'data' => $data];

        if (! $atStart) {
            return [...$blocks, $block];
        }

        $position = $this->hasEntryBlock($blocks) ? 1 : 0;

        return [...array_slice($blocks, 0, $position), $block, ...array_slice($blocks, $position)];
    }

    /**
     * Blok akışını çizer.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    public function body(array $blocks, SiteContext $context): HtmlString
    {
        return $this->renderer->render($blocks, $context);
    }

    /**
     * Sayfayı kurar: genel sayfa şablonu, panel SEO'su, ekmek kırıntısı ve (varsa) sayfaya özgü yapısal veri düğümleri.
     *
     * @param  array<int, array<string, mixed>>  $blocks  Çizilen blok akışı (giriş bloğu kararı ve blok yapısal veri katkıları için).
     * @param  list<array<string, mixed>>  $nodes  Sayfaya özgü ek yapısal veri düğümleri.
     * @param  bool  $noindex  Sayfanın verisi yokken dizine kapatılır.
     */
    public function assemble(SiteContext $context, Page $page, PageTranslation $translation, array $blocks, HtmlString $body, string $defaultSchema, array $nodes = [], bool $noindex = false): SitePage
    {
        $locale = $context->locale;

        return new SitePage(
            view: 'site.pages.generic',
            data: [
                'page' => $page,
                'title' => $translation->title,
                'summary' => $translation->headerSummary(),
                'hasEntryBlock' => $this->hasEntryBlock($blocks),
                'body' => $body,
            ],
            seo: $this->seo->input(
                $context,
                $page,
                $translation,
                type: 'page',
                variables: ['excerpt' => (string) $translation->summary],
                breadcrumbs: $this->breadcrumbs->forPage($page, $locale),
                noindex: $noindex,
            ),
            schemaType: $this->seo->schemaType($page, $locale, $defaultSchema),
            jsonLdNodes: $this->seo->jsonLd($page, $locale, [...$this->blocks->jsonLd($blocks, $context), ...$nodes]),
            lastModified: $translation->content_updated_at ?? $translation->updated_at,
            alternates: $this->urls->alternates($page),
            cacheable: ! $context->preview,
        );
    }
}
