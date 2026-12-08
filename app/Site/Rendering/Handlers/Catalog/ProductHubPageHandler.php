<?php

namespace App\Site\Rendering\Handlers\Catalog;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Site\Catalog\CatalogPageBuilder;
use App\Site\Catalog\FeaturePages;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use App\Site\Seo\Markdown\TranslationMarkdown;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Ürün merkezi (`PageKind::ProductErp`, `PageKind::ProductCrm`): editörün blok akışı + ürün altındaki özellik sayfalarına
 * bağlantı listesi. Liste, giriş bloğundan (hero) hemen sonra gelir; giriş bloğu yoksa blok akışının başına konur.
 */
final class ProductHubPageHandler implements ProvidesMarkdown, SiteHandler
{
    public function __construct(
        private readonly CatalogPageBuilder $pages,
        private readonly FeaturePages $features,
        private readonly TranslationMarkdown $translations,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $this->pages->supports($context, PageKind::ProductErp, PageKind::ProductCrm);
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
        $blocks = $this->pages->visibleBlocks($translation->blocks, $context);
        $split = $this->pages->hasEntryBlock($blocks) ? 1 : 0;

        $body = new HtmlString(
            $this->pages->body(array_slice($blocks, 0, $split), $context)
            .$this->features->section($page, $context)
            .$this->pages->body(array_slice($blocks, $split), $context),
        );

        return $this->pages->assemble($context, $page, $translation, $blocks, $body, defaultSchema: 'WebPage');
    }

    public function markdown(SiteContext $context): ?MarkdownContent
    {
        if (! $context->subject instanceof Page) {
            return null;
        }

        return $this->translations->content($this->pages->translation($context->subject, $context), $context)
            ->with($this->features->markdown($context->subject, $context->locale));
    }
}
