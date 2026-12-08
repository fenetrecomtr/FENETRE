<?php

namespace App\Services\Monitoring\Status\Page;

use App\Services\Monitoring\Status\Http\StatusResponse;
use App\Services\Monitoring\Status\StatusCache;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Rendering\SiteRenderer;
use App\Support\Ops\CspNonce;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\SiteIdentity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Durum sitesi sayfalarını sitenin tek çizim hattından geçirir (`SiteRenderer`): üst bar, alt bilgi, menüler, dil listesi,
 * SEO ve PWA verisi panelden gelir. İki yanıt türü vardır:
 *  - Genel sayfalar (özet, olay): oturumsuz ve çerezsizdir; HTML kısa süreli önbelleğe (`StatusCache`) ve paylaşımlı önbelleğe
 *    girer (ETag/304, `public, max-age`). Önbelleğe giren gövdede istek başına nonce bulunamaz: Vite etiketlerindeki nonce
 *    çıkarılır (betik ve stil dosyaları `'self'` ile zaten izinlidir), satır içi bloklara nonce yanıt başlığıyla birlikte
 *    `SecurityHeaders` tarafından sonradan yazılır.
 *  - Abonelik sayfaları kişiye özeldir (imzalı adres, adres bilgisi): önbelleğe girmez ve dizinlenmez.
 */
final class StatusPageRenderer
{
    /** `SiteContext` "tür" anahtarı: durum sayfaları içerik işleyicilerine gitmez. */
    private const KIND = 'status';

    public function __construct(
        private readonly SiteRenderer $renderer,
        private readonly StatusCache $cache,
        private readonly SiteIdentity $site,
    ) {}

    /**
     * Önbelleğe alınabilir genel sayfa.
     *
     * @param  Closure(): StatusPage  $page  Önbellek boşsa sayfayı üretir (veri sorguları yalnız o zaman çalışır).
     */
    public function cached(Request $request, string $cacheKey, Closure $page): Response
    {
        $html = $this->cache->remember($cacheKey.':'.app()->getLocale(), fn (): string => $this->html($request, $page()));

        return StatusResponse::cacheable($request, $html, 'text/html; charset=UTF-8')
            ->header('Content-Language', app()->getLocale());
    }

    /** Kişiye özel, önbelleğe girmeyen ve dizinlenmeyen sayfa. */
    public function private(Request $request, StatusPage $page): Response
    {
        return StatusResponse::private(
            $this->renderer->render($request, $this->context($request), $this->sitePage($request, $page)),
        );
    }

    /** Önbelleğe girecek gövde: nonce'tan arındırılmış tam HTML. */
    private function html(Request $request, StatusPage $page): string
    {
        $html = $this->renderer->render($request, $this->context($request), $this->sitePage($request, $page))->getContent();
        $nonce = CspNonce::for($request);

        return $nonce === null ? (string) $html : str_replace(' nonce="'.$nonce.'"', '', (string) $html);
    }

    private function context(Request $request): SiteContext
    {
        return new SiteContext(app()->getLocale(), trim($request->getPathInfo(), '/'), null, self::KIND);
    }

    private function sitePage(Request $request, StatusPage $page): SitePage
    {
        $locale = app()->getLocale();
        $path = '/'.trim($request->getPathInfo(), '/');

        return new SitePage(
            view: $page->view,
            data: [...$page->data, 'pageTitle' => $page->title, 'pageDescription' => $page->description],
            seo: new PageSeoInput(
                path: $path,
                locale: $locale,
                title: $page->title,
                description: $page->description,
                // Kanonik adres dil parametresiz yoldur: aynı sayfanın dil sürümleri tek adreste toplanır.
                canonicalUrl: $this->site->url($path),
                noindex: ! $page->indexable,
                nofollow: ! $page->indexable,
            ),
            breadcrumbs: $page->breadcrumbs,
            alternates: $this->languageLinks($path),
            status: $page->status,
            cacheable: false,
        );
    }

    /**
     * Dil değiştirici bağlantıları: aynı yol, `?lang=` ile (yollar dil-nötrdür). İmza ve kimlik sorguları taşınmaz.
     *
     * @return array<string, string>
     */
    private function languageLinks(string $path): array
    {
        $links = [];

        foreach (array_keys((array) config('locales.supported')) as $locale) {
            $links[(string) $locale] = $path.'?'.http_build_query(['lang' => $locale]);
        }

        return $links;
    }
}
