<?php

namespace App\Services\Support\Portal;

use App\Services\Support\Portal\Data\PortalPage;
use App\Services\Support\Portal\Forms\PlainFormResult;
use App\Site\Rendering\Breadcrumbs;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Rendering\SiteRenderer;
use App\Support\DesignSystem\ErrorSummary;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\SiteIdentity;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Destek portalı sayfalarını sitenin tek çizim hattından geçirir (`SiteRenderer`): üst bar, alt bilgi, menüler, dil listesi ve
 * PWA başlık verisi panelden gelir. Portal sayfaları kişiye özeldir; bu yüzden hiçbiri dizinlenmez ya da önbelleğe girmez
 * (başlıkları `PortalSecurityHeaders` ayrıca sabitler). Dil değiştirici, portal yolları dil-nötr olduğundan `?lang=` bağlantılarıdır.
 */
final class PortalPageRenderer
{
    /** `SiteContext`in "tür" anahtarı: portal sayfaları içerik işleyicilerine gitmez. */
    private const KIND = 'support';

    public function __construct(
        private readonly SiteRenderer $renderer,
        private readonly Breadcrumbs $breadcrumbs,
        private readonly SiteIdentity $identity,
    ) {}

    public function render(Request $request, PortalPage $page): Response
    {
        // Betiksiz hatalı gönderimin yanıtı: sayfa başlığı hata ön ekini alır.
        if (PlainFormResult::carriesErrors($request)) {
            $request->attributes->set(ErrorSummary::REQUEST_FLAG, true);
        }

        $locale = app()->getLocale();
        $path = trim($request->getPathInfo(), '/');
        $context = new SiteContext($locale, $path, null, self::KIND);

        $sitePage = new SitePage(
            view: $page->view,
            data: [...$page->data, 'pageTitle' => $page->title, 'pageDescription' => $page->description],
            seo: new PageSeoInput(
                path: '/'.$path,
                locale: $locale,
                title: $page->title,
                description: $page->description,
                // Kanonik adres sorgusuzdur (jeton ve dil parametresi girmez) ve istek host'undan değil yapılandırılmış site adresinden üretilir.
                canonicalUrl: $page->canonicalUrl ?? $this->identity->url('/'.$path),
                noindex: true,
                nofollow: true,
            ),
            // Her portal sayfası iç sayfadır: sayfanın verdiği yol sitenin ana sayfasından başlar.
            breadcrumbs: $page->breadcrumbs === [] ? [] : [$this->breadcrumbs->home($locale), ...$page->breadcrumbs],
            alternates: $this->languageLinks($request),
            status: $page->status,
            cacheable: false,
        );

        return $this->renderer->render($request, $context, $sitePage);
    }

    /**
     * Dil değiştirici bağlantıları: aynı yol, `?lang=` ile. Jeton sorgusu taşınmaz (adrese sızmaz).
     *
     * @return array<string, string>
     */
    private function languageLinks(Request $request): array
    {
        $path = $request->getPathInfo();
        $links = [];

        foreach (array_keys((array) config('locales.supported')) as $locale) {
            $links[(string) $locale] = $path.'?'.http_build_query(['lang' => $locale]);
        }

        return $links;
    }
}
