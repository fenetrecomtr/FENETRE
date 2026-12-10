<?php

namespace App\Site\Seo\Sources;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Catalog\FeatureMatrix;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\Markdown\MarkdownTwin;
use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\Geo\Sources\ContentSource;
use App\Support\Seo\SiteIdentity;

/**
 * llms dosyalarının "sayfalar" bölümü: ürün ve kurumsal sayfalar (ana sayfa, ERP, CRM, hakkımızda...).
 * Yasal sayfalar, SSS ve iletişim kendi kaynaklarında/bölümlerinde yer alır; yardımcı sayfalar ve arama
 * motorlarına kapalı sayfalar hiç girmez.
 */
final class PageContentSource implements ContentSource
{
    /** Bu bölüme girmeyen sayfa türleri. */
    private const EXCLUDED = [
        PageKind::Search, PageKind::NotFound, PageKind::Faq, PageKind::Contact,
        PageKind::Privacy, PageKind::Terms, PageKind::Cookies, PageKind::Kvkk, PageKind::Impressum,
    ];

    public function __construct(
        private readonly SiteUrlGenerator $urls,
        private readonly MarkdownTwin $twin,
        private readonly FeatureMatrix $matrix,
    ) {}

    public function key(): string
    {
        return 'pages';
    }

    public function label(string $locale): string
    {
        return __('site_search.llms.pages', [], $locale);
    }

    public function items(string $locale, SiteIdentity $site): iterable
    {
        $excluded = array_map(fn (PageKind $kind): string => $kind->value, self::EXCLUDED);

        foreach (Page::query()->whereNotIn('kind', $excluded)->orderBy('sort_order')->orderBy('id')->get() as $page) {
            $translation = $page->publishedTranslationFor($locale);
            $url = $this->urls->url($page, $locale);

            if (! $translation instanceof PageTranslation || $url === null) {
                continue;
            }

            // Dizinlenebilirlik: SEO satırı varsa onun `robots_index` değeri, yoksa sayfanın `noindex_default` varsayılanı.
            $seo = $page->seoFor($locale);

            if ($seo === null ? $page->noindex_default : ! $seo->robots_index) {
                continue;
            }

            if ($page->kind === PageKind::Compare && ! $this->matrix->hasData()) {
                continue;
            }

            yield new LlmsItem(
                title: $translation->title,
                url: $url,
                summary: (string) $translation->summary,
                markdown: trim((string) $this->twin->forContent($page, $locale)?->body),
                updatedAt: $translation->content_updated_at ?? $translation->updated_at,
                markdownUrl: $this->urls->markdownUrl($page, $locale),
            );
        }
    }
}
