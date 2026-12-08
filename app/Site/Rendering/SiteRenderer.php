<?php

namespace App\Site\Rendering;

use App\Site\Blocks\BlockWindow;
use App\Site\Rendering\Chrome\SiteChrome;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\JsonLd\SiteJsonLdFactory;
use App\Site\Seo\Markdown\MarkdownNegotiator;
use App\Site\Seo\Markdown\MarkdownTwin;
use App\Site\Settings\SiteSettings;
use App\Support\DesignSystem\ErrorSummary;
use App\Support\Pwa\HeadData;
use App\Support\Pwa\PwaSurface;
use App\Support\Seo\Data\ResolvedSeo;
use App\Support\Seo\SeoResolver;
use App\Support\Seo\SiteIdentity;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * İşleyicinin ürettiği `SitePage`i tam HTML yanıtına çevirir; sitenin TEK render hattıdır:
 * SEO çözümü (panel -> şablon -> site varsayılanı), yapısal veri grafiği, sayfa kabuğu, PWA head verisi ve
 * önbellek/doğrulayıcı başlıkları. HİÇBİR SEO, metin ya da marka değeri burada üretilmez; hepsi panelden gelir.
 */
final class SiteRenderer
{
    public function __construct(
        private readonly SeoResolver $seoResolver,
        private readonly SiteJsonLdFactory $jsonLd,
        private readonly SiteChrome $chrome,
        private readonly HeadData $pwa,
        private readonly SiteUrlGenerator $urls,
        private readonly MarkdownTwin $twin,
        private readonly SiteSettings $settings,
        private readonly BlockWindow $window,
        private readonly SiteIdentity $identity,
    ) {}

    public function render(Request $request, SiteContext $context, SitePage $page): Response
    {
        $input = $page->breadcrumbs === [] ? $page->seo : $page->seo->withBreadcrumbs($page->breadcrumbs);
        $seo = $this->seoResolver->resolve($input);
        $markdownUrl = $this->markdownUrl($context, $page, $seo->indexable);

        $html = view($page->view, [
            ...$page->data,
            'context' => $context,
            'seo' => ErrorSummary::requestFailed($request) ? $this->failedFormHead($seo, $context->locale) : $seo,
            'jsonLd' => $page->status === 200 && $seo->indexable
                ? $this->jsonLd->graph($seo, $context->locale, $page->schemaType, $page->lastModified, $page->jsonLdNodes)->toJson()
                : null,
            'pwa' => $this->pwa->for(PwaSurface::Site),
            'chrome' => $this->chrome->build($context, $page),
            'crumbs' => count($seo->breadcrumbs) >= 2 ? $this->visibleCrumbs($seo->breadcrumbs) : [],
            'markdownUrl' => $markdownUrl,
        ])->render();

        return $this->respond($request, $page, $context, $html, $markdownUrl);
    }

    /** Hatalı gönderimin yanıtında yalnız belge başlığı "Hata:" ön eki alır (ekran okuyucu sayfayı önce başlığından tanır). */
    private function failedFormHead(ResolvedSeo $seo, string $locale): ResolvedSeo
    {
        return new ResolvedSeo(...[...get_object_vars($seo), 'title' => ErrorSummary::pageTitle($seo->title, $locale)]);
    }

    /**
     * Sayfanın Markdown ikizinin adresi: yalnız içeriğe bağlı, dizinlenebilir ve ikizi olan sayfalarda.
     */
    private function markdownUrl(SiteContext $context, SitePage $page, bool $indexable): ?string
    {
        if ($page->status !== 200 || $context->preview || $context->page() > 1 || ! $indexable || $context->subject === null || ! $this->twin->eligible($context->subject, $context->locale)) {
            return null;
        }

        return $this->urls->markdownUrl($context->subject, $context->locale);
    }

    /**
     * Görünür kırıntı: sitenin kendi adresleri kök göreli yazılır (başka kaynaktan açılan kurulum siteden çıkmaz);
     * mutlak adres yalnız yapısal veridedir. İlk basamak (ana sayfa) görünürde sitenin adını taşır; "Ana Sayfa" anlamı
     * `hint` olarak görsel olarak gizli kalır (ekran okuyucu ve bağlantı metni), yapısal veri ise "Ana Sayfa" adını korur.
     *
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     * @return list<array{label: string, href: string, hint?: string}>
     */
    private function visibleCrumbs(array $breadcrumbs): array
    {
        return array_map(function (array $crumb, int $index): array {
            $visible = ['label' => $crumb['name'], 'href' => $this->identity->relativeUrl($crumb['url'])];

            return $index === 0 ? ['label' => $this->identity->name(), 'hint' => $crumb['name']] + $visible : $visible;
        }, $breadcrumbs, array_keys($breadcrumbs));
    }

    /** Gövde ve başlıklar: önbellek süreleri ayardan, doğrulayıcılar (ETag/Last-Modified) 304'ü mümkün kılar. */
    private function respond(Request $request, SitePage $page, SiteContext $context, string $html, ?string $markdownUrl): Response
    {
        $response = response($html, $page->status)->header('Content-Type', 'text/html; charset=UTF-8');
        $response->header('Content-Language', $context->locale);
        $response->header('Vary', 'Accept, Accept-Encoding');

        if ($markdownUrl !== null) {
            $response->header('Link', '<'.$markdownUrl.'>; rel="alternate"; type="'.MarkdownNegotiator::MEDIA_TYPE.'"');
        }

        if ($page->status === 200 && $page->cacheable) {
            $response->header('Cache-Control', sprintf('public, max-age=%d, stale-while-revalidate=%d', $this->settings->cache_max_age, $this->settings->cache_swr));
            $response->setEtag(md5($html));

            if ($page->lastModified !== null) {
                // Zamanlanmış blok açılıp kapandıysa sayfa o an değişmiştir: yalnız tarihle doğrulayan istemci bayat kalmaz.
                $response->setLastModified(max($page->lastModified, $this->window->lastChange() ?? $page->lastModified));
            }

            $response->isNotModified($request);

            return $response;
        }

        // Önizleme ve hata yanıtları paylaşımlı önbelleğe girmez; hata sayfaları dizinlenmez.
        $response->header('Cache-Control', 'private, no-store');

        if ($page->status >= 400 || $context->preview) {
            $response->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
