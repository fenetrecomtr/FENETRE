<?php

namespace App\Site\Rendering\Handlers\Search;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\Breadcrumbs;
use App\Site\Rendering\Handlers\PaginatesList;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Search\SearchPageBuilder;
use App\Site\Seo\ContentSeo;
use App\Support\Seo\Data\PageSeoInput;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Arama sonuç sayfası (`PageKind::Search`). Başlık, açıklama ve SEO alanları panelden girilen sayfa satırından gelir;
 * sonuçları `SearchPageBuilder` kurar. Sorgulu (`?q=`) yanıtlar `noindex, follow` olur ve sunucu önbelleğine girmez;
 * sorgusuz sayfa panel SEO değerleriyle sıradan bir sayfa gibi dizinlenir ve önbelleğe girer.
 */
final class SearchHandler implements PaginatesList, SiteHandler
{
    /** Genel sayfa işleyicisinin (öncelik 0) önüne geçen tür işleyici önceliği. */
    private const PRIORITY = 100;

    public function __construct(
        private readonly SearchPageBuilder $builder,
        private readonly ContentSeo $seo,
        private readonly Breadcrumbs $breadcrumbs,
        private readonly SiteUrlGenerator $urls,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $context->subject instanceof Page && $context->subject->kind === PageKind::Search;
    }

    public function priority(): int
    {
        return self::PRIORITY;
    }

    public function handle(SiteContext $context): SitePage
    {
        $page = $context->subject;

        if (! $page instanceof Page) {
            throw new NotFoundHttpException;
        }

        $translation = $context->preview ? $page->translationFor($context->locale) : $page->publishedTranslationFor($context->locale);

        if (! $translation instanceof PageTranslation) {
            throw new NotFoundHttpException;
        }

        $view = $this->builder->build($context->locale, $context->query, $context->page());
        $hasQuery = $view['query'] !== '';

        // Sorgusuz arama sayfasının tek sayfası vardır.
        if (! $hasQuery && $context->page() > 1) {
            throw new NotFoundHttpException;
        }

        return new SitePage(
            view: 'site.search.results',
            data: [
                ...$view,
                'title' => $translation->title,
                'summary' => $translation->headerSummary(),
            ],
            seo: $this->seoInput($context, $page, $translation, $hasQuery),
            schemaType: $this->seo->schemaType($page, $context->locale),
            jsonLdNodes: $this->seo->jsonLd($page, $context->locale),
            lastModified: $translation->content_updated_at ?? $translation->updated_at,
            alternates: $this->urls->alternates($page),
            cacheable: ! $hasQuery && ! $context->preview,
        );
    }

    /** Panel SEO girdisi; sorgulu sayfa her zaman `noindex` (kanonik sorgusuz arama sayfasıdır). */
    private function seoInput(SiteContext $context, Page $page, PageTranslation $translation, bool $hasQuery): PageSeoInput
    {
        $input = $this->seo->input(
            $context,
            $page,
            $translation,
            type: 'page',
            variables: ['excerpt' => (string) $translation->summary],
            breadcrumbs: $this->breadcrumbs->forPage($page, $context->locale),
        );

        return $hasQuery ? new PageSeoInput(...[...get_object_vars($input), 'noindex' => true, 'nofollow' => false]) : $input;
    }
}
