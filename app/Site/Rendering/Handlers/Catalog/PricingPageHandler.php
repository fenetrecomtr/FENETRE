<?php

namespace App\Site\Rendering\Handlers\Catalog;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Catalog\CatalogJsonLd;
use App\Site\Catalog\CatalogPageBuilder;
use App\Site\Catalog\FeatureMatrix;
use App\Site\Catalog\PlanCatalog;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use App\Site\Seo\Markdown\TranslationMarkdown;
use App\Support\Seo\SiteIdentity;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Fiyat sayfası (`PageKind::Pricing`): plan satırları (`pricing_table`) ve karşılaştırma matrisi (`compare_table`).
 * Editörün blok akışı esastır; bu iki blok akışta yoksa işleyici tamamlar (matris yalnız özellik satırı tanımlıysa).
 * Plan başına Product/Offer yapısal verisi eklenir (yalnız satın alınabilir ve fiyatlı planlar).
 */
final class PricingPageHandler implements ProvidesMarkdown, SiteHandler
{
    public function __construct(
        private readonly CatalogPageBuilder $pages,
        private readonly PlanCatalog $plans,
        private readonly FeatureMatrix $matrix,
        private readonly CatalogJsonLd $jsonLd,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
        private readonly SiteIdentity $identity,
        private readonly TranslationMarkdown $translations,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $this->pages->supports($context, PageKind::Pricing);
    }

    public function priority(): int
    {
        return 100;
    }

    public function handle(SiteContext $context): SitePage
    {
        $page = $context->subject;

        if (! $page instanceof Page) {
            throw new NotFoundHttpException;
        }

        $translation = $this->pages->translation($page, $context);
        $blocks = $this->blocks($translation, $context);

        $url = $this->urls->url($page, $context->locale) ?? $this->identity->url($this->policy->path($context->locale, $context->path));

        return $this->pages->assemble(
            $context,
            $page,
            $translation,
            $blocks,
            $this->pages->body($blocks, $context),
            defaultSchema: 'WebPage',
            nodes: $this->jsonLd->plans($context, $this->plans->offers($context), $url),
        );
    }

    public function markdown(SiteContext $context): ?MarkdownContent
    {
        if (! $context->subject instanceof Page) {
            return null;
        }

        $translation = $this->pages->translation($context->subject, $context);

        return $this->translations->content($translation, $context, $this->blocks($translation, $context));
    }

    /** @return array<int, array<string, mixed>> Editörün akışı; fiyat tablosu ve (verisi varsa) karşılaştırma yoksa eklenir. */
    private function blocks(PageTranslation $translation, SiteContext $context): array
    {
        $blocks = $this->pages->withBlock($this->pages->visibleBlocks($translation->blocks, $context), 'pricing_table', atStart: true);

        return $this->matrix->build($context) === null ? $blocks : $this->pages->withBlock($blocks, 'compare_table', atStart: false);
    }
}
