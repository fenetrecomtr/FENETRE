<?php

namespace App\Site\Rendering\Handlers\Blog;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Blocks\BlockRegistry;
use App\Site\Blocks\BlockWindow;
use App\Site\Blog\BlogJsonLd;
use App\Site\Blog\ListingFactory;
use App\Site\Blog\ListingView;
use App\Site\Blog\PostCard;
use App\Site\Blog\PostMarkdown;
use App\Site\Blog\PostQuery;
use App\Site\Rendering\BlockRenderer;
use App\Site\Rendering\Breadcrumbs;
use App\Site\Rendering\Handlers\PaginatesList;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Seo\ContentSeo;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use App\Site\Seo\Markdown\TranslationMarkdown;
use Carbon\CarbonInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Blog dizin sayfası: sayfa başlığı, kategori çipleri, öne çıkan yazı + yazı akışı ve sayfalama. Sayfanın kendi blokları
 * (panelden eklenen giriş, çağrı bandı vb.) akıştan sonra basılır; ilk blok çizilebilen bir giriş (`hero`) ise sayfanın
 * H1'i odur, bloklar akıştan ÖNCE gelir ve sayfa başlığı basılmaz.
 *
 * SEO (başlık, açıklama, kanonik, hreflang, robots, Open Graph) panelden gelir (`ContentSeo`); 2. sayfadan itibaren
 * kanonik `?page=N` olur. Sayfaya özgü yapısal veri: `CollectionPage` + yazı listesi (`ItemList`).
 */
final class BlogIndexHandler implements PaginatesList, ProvidesMarkdown, SiteHandler
{
    public function __construct(
        private readonly ListingFactory $listings,
        private readonly ListingView $view,
        private readonly BlockRenderer $renderer,
        private readonly BlockRegistry $blocks,
        private readonly ContentSeo $seo,
        private readonly Breadcrumbs $breadcrumbs,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
        private readonly BlogJsonLd $jsonLd,
        private readonly BlockWindow $window,
        private readonly PostQuery $posts,
        private readonly TranslationMarkdown $translations,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $context->subject instanceof Page && $context->subject->kind === PageKind::BlogIndex;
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

        $locale = $context->locale;
        $translation = $page->visibleTranslationFor($locale, $context->preview);

        if (! $translation instanceof PageTranslation) {
            throw new NotFoundHttpException;
        }

        $basePath = $this->urls->path($page, $locale) ?? $this->policy->path($locale, $context->path);
        $listing = $this->listings->build($context, $basePath, withFeatured: true);
        $blocks = $this->window->forContext($translation->blocks, $context);
        $hasEntryBlock = $this->renderer->startsWithEntry($blocks);

        $input = $this->seo->input(
            $context,
            $page,
            $translation,
            type: 'page',
            variables: ['excerpt' => (string) $translation->summary],
            breadcrumbs: $this->breadcrumbs->forPage($page, $locale),
        );

        $nodes = array_filter([$this->jsonLd->itemList($this->jsonLd->pageUrl($input), $listing->items)]);

        return new SitePage(
            view: 'site.blog.listing',
            data: [
                ...$this->view->data($locale, $listing, ['title' => $translation->title, 'description' => $translation->headerSummary(), 'eyebrow' => __('site_blog.index.eyebrow', [], $locale), 'note' => __('site_blog.index.note', [], $locale), 'avatar' => null], $basePath),
                'body' => $this->renderer->render($blocks, $context),
                'hasEntryBlock' => $hasEntryBlock,
            ],
            seo: $input,
            schemaType: $this->seo->schemaType($page, $locale, 'CollectionPage'),
            jsonLdNodes: $this->seo->jsonLd($page, $locale, [...$nodes, ...$this->blocks->jsonLd($blocks, $context)]),
            lastModified: collect([$translation->content_updated_at ?? $translation->updated_at, $listing->lastModified()])->filter()->max(),
            alternates: $this->urls->alternates($page),
            cacheable: ! $context->preview,
        );
    }

    public function markdown(SiteContext $context): ?MarkdownContent
    {
        $translation = $context->subject instanceof Page ? $context->subject->publishedTranslationFor($context->locale) : null;

        if (! $translation instanceof PageTranslation) {
            return null;
        }

        $cards = $this->posts->listing($context->locale, 1, PostMarkdown::LIMIT)->items;

        return $this->translations->content($translation, $context)
            ->with(PostMarkdown::feed($cards, $context->locale))
            ->modifiedAtLeast(...array_map(fn (PostCard $card): ?CarbonInterface => $card->modifiedAt, $cards));
    }
}
