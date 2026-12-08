<?php

namespace App\Site\Rendering\Handlers\Catalog;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Catalog\CatalogLinks;
use App\Site\Catalog\CatalogPageBuilder;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use App\Site\Seo\Markdown\TranslationMarkdown;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Modül dizini (`PageKind::ModulesIndex`): sayfa içeriğini veri üretir; editör blok koymasa da giriş metinli ve fiyatlı
 * `module_grid` (tüm etkin modüller, `services-index` bölümü), çağrı bandı koymasa da sayfa sonunda iletişim çağrısı
 * basılır. Sayfa türü koleksiyon sayfasıdır (`CollectionPage`).
 */
final class ModulesIndexPageHandler implements ProvidesMarkdown, SiteHandler
{
    public function __construct(
        private readonly CatalogPageBuilder $pages,
        private readonly CatalogLinks $links,
        private readonly TranslationMarkdown $translations,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $this->pages->supports($context, PageKind::ModulesIndex);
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

        return $this->pages->assemble($context, $page, $translation, $blocks, $this->pages->body($blocks, $context), defaultSchema: 'CollectionPage');
    }

    public function markdown(SiteContext $context): ?MarkdownContent
    {
        if (! $context->subject instanceof Page) {
            return null;
        }

        $translation = $this->pages->translation($context->subject, $context);

        return $this->translations->content($translation, $context, $this->blocks($translation, $context));
    }

    /** @return array<int, array<string, mixed>> Editörün akışı; modül dizini ve çağrı bandı yoksa eklenir. */
    private function blocks(PageTranslation $translation, SiteContext $context): array
    {
        $line = fn (string $key): string => __('site_catalog.module_grid.'.$key, [], $context->locale);
        $intro = filled($translation->summary) ? [] : ['intro' => $line('intro')];

        $blocks = $this->pages->withBlock($this->pages->visibleBlocks($translation->blocks, $context), 'module_grid', atStart: true, data: ['show_prices' => true, ...$intro]);

        return $this->pages->withBlock($blocks, 'cta_banner', atStart: false, data: [
            'title' => $line('cta_title'),
            'text' => $line('cta_text'),
            'buttons' => [['label' => $line('cta_button'), 'url' => $this->links->contact($context), 'style' => 'primary']],
        ]);
    }
}
