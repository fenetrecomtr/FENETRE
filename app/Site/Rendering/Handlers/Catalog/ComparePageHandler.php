<?php

namespace App\Site\Rendering\Handlers\Catalog;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Catalog\CatalogPageBuilder;
use App\Site\Catalog\FeatureMatrix;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use App\Site\Seo\Markdown\TranslationMarkdown;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Karşılaştırma sayfası (`PageKind::Compare`): sayfa içeriğini veri üretir; editör blok koymasa da `compare_table`
 * (plan sütunları x özellik grupları) basılır. Özellik satırı tanımlı değilse matris yerine boş durum görünür ve sayfa
 * dizine kapanır (site haritasına da girmez).
 */
final class ComparePageHandler implements ProvidesMarkdown, SiteHandler
{
    public function __construct(
        private readonly CatalogPageBuilder $pages,
        private readonly FeatureMatrix $matrix,
        private readonly TranslationMarkdown $translations,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $this->pages->supports($context, PageKind::Compare);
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

        return $this->pages->assemble($context, $page, $translation, $blocks, $this->pages->body($blocks, $context), defaultSchema: 'WebPage', noindex: ! $this->matrix->hasData());
    }

    /** Verisiz karşılaştırma sayfası dizine kapalıdır: ikizi de yoktur. */
    public function markdown(SiteContext $context): ?MarkdownContent
    {
        if (! $context->subject instanceof Page || ! $this->matrix->hasData()) {
            return null;
        }

        $translation = $this->pages->translation($context->subject, $context);

        return $this->translations->content($translation, $context, $this->blocks($translation, $context));
    }

    /** @return array<int, array<string, mixed>> Editörün akışı; karşılaştırma bloğu yoksa eklenir. */
    private function blocks(PageTranslation $translation, SiteContext $context): array
    {
        return $this->pages->withBlock($this->pages->visibleBlocks($translation->blocks, $context), 'compare_table', atStart: true);
    }
}
