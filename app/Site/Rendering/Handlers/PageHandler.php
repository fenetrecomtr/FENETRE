<?php

namespace App\Site\Rendering\Handlers;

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
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Genel sayfa işleyicisi: sayfa başlığı (giriş bloğu yoksa) + blok akışı. Tüm sayfa türleri için SON ÇAREDİR (öncelik 0);
 * türe özgü bir işleyici (arama, blog, katalog...) bağlama uyuyorsa o seçilir.
 *
 * SEO, kanonik, hreflang ve yapısal veri değerlerinin tamamı panelden gelir (`ContentSeo`); bu sınıf sabit değer yazmaz.
 */
final class PageHandler implements SiteHandler
{
    /** Özeti girilmemiş sayfanın meta açıklaması yedeğinin en çok karakter sayısı. */
    private const EXCERPT_LENGTH = 155;

    /** Sayfa türüne göre varsayılan schema.org türü; panelde seçilen tür bunun yerine geçer. */
    private const SCHEMA_TYPES = [
        'about' => 'AboutPage',
        'contact' => 'ContactPage',
        'blog_index' => 'CollectionPage',
        'modules_index' => 'CollectionPage',
    ];

    public function __construct(
        private readonly BlockRenderer $renderer,
        private readonly BlockRegistry $blocks,
        private readonly ContentSeo $seo,
        private readonly Breadcrumbs $breadcrumbs,
        private readonly SiteUrlGenerator $urls,
        private readonly BlockWindow $window,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $context->subject instanceof Page;
    }

    public function priority(): int
    {
        return 0;
    }

    public function handle(SiteContext $context): SitePage
    {
        $page = $context->subject;

        if (! $page instanceof Page) {
            throw new NotFoundHttpException;
        }

        $translation = $this->translation($page, $context);
        $blocks = $this->window->forContext($translation->blocks, $context);
        $locale = $context->locale;
        $entry = $this->renderer->startsWithEntry($blocks);
        // Giriş bloğu ayrı çizilir: yan sütunlu şablonlar (iletişim) onu tam genişlikte tutup akışın geri kalanını sütuna alır.
        $lead = $this->renderer->render($entry ? array_slice($blocks, 0, 1) : [], $context);
        $rest = $entry ? array_slice($blocks, 1) : $blocks;
        // Sondaki çağrı bandı ayrıca verilir: sayfaya özgü bölüm (ör. şirket bilgileri) ondan önce basılabilir. Bloklar
        // sayfadaki sırayla çizilir; böylece bölüm kimlikleri değişmez.
        $tail = ($rest !== [] && ($rest[array_key_last($rest)]['type'] ?? null) === 'cta_banner') ? array_splice($rest, -1) : [];
        $main = $this->renderer->render($rest, $context);
        $closing = $this->renderer->render($tail, $context);
        $flow = new HtmlString($main->toHtml().$closing->toHtml());

        return new SitePage(
            view: 'site.pages.generic',
            data: [
                'title' => $translation->title,
                'summary' => $translation->headerSummary(),
                'hasEntryBlock' => $entry,
                'lead' => $lead,
                'flow' => $flow,
                'beforeClosing' => new HtmlString($lead->toHtml().$main->toHtml()),
                'closing' => $closing,
                'body' => new HtmlString($lead->toHtml().$flow->toHtml()),
            ],
            seo: $this->seo->input(
                $context,
                $page,
                $translation,
                type: $page->kind === PageKind::Home ? 'home' : 'page',
                variables: ['excerpt' => $this->excerpt($translation, $context)],
                breadcrumbs: $this->breadcrumbs->forPage($page, $locale),
            ),
            schemaType: $this->seo->schemaType($page, $locale, self::SCHEMA_TYPES[$page->kind->value] ?? 'WebPage'),
            jsonLdNodes: $this->seo->jsonLd($page, $locale, $this->blocks->jsonLd($blocks, $context)),
            lastModified: $translation->content_updated_at ?? $translation->updated_at,
            alternates: $this->urls->alternates($page),
            cacheable: ! $context->preview,
            translation: $translation,
        );
    }

    /**
     * Sayfa açıklaması yedeği zinciri: özet; o da boşsa görünen blokların düz metninden kırpılmış ilk bölüm.
     * Böylece özeti girilmemiş sayfa meta açıklamasız kalmaz (şablon ve site varsayılanı bunun önünde değerlendirilir).
     */
    private function excerpt(PageTranslation $translation, SiteContext $context): string
    {
        if (filled($translation->summary)) {
            return (string) $translation->summary;
        }

        $text = trim(preg_replace('/\s+/u', ' ', $this->blocks->searchText($this->window->forContext($translation->blocks, $context), windowed: false)) ?? '');

        return Str::limit($text, self::EXCERPT_LENGTH, '', preserveWords: true);
    }

    /** Dildeki içerik satırı: yayımda olan; önizlemede taslak da. */
    private function translation(Page $page, SiteContext $context): PageTranslation
    {
        $translation = $page->visibleTranslationFor($context->locale, $context->preview);

        if (! $translation instanceof PageTranslation) {
            throw new NotFoundHttpException;
        }

        return $translation;
    }
}
