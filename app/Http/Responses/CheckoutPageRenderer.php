<?php

namespace App\Http\Responses;

use App\Site\Rendering\Breadcrumbs;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Rendering\SiteRenderer;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\SiteIdentity;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ödeme akışı sayfalarını genel sitenin tek çizim hattından geçirir (`SiteRenderer`): üst bar, alt bilgi, PWA ve SEO
 * etiketleri panelden gelen verilerle aynı kabukta basılır. Bu sayfalar kişiye özeldir; bu yüzden hiçbiri dizinlenmez ve
 * önbelleğe alınmaz (`cacheable: false`, `noindex`). Başlık ve açıklama SEO şablonlarının değişkeni olarak verilir, böylece
 * panelde tanımlı başlık şablonu (örn. "Başlık | Site Adı") burada da uygulanır.
 */
final class CheckoutPageRenderer
{
    /** Sayfa kabuğunun menü ve dil verisi için kullandığı yol; gerçek rota `routes/web/billing-checkout.php` içindedir. */
    private const PATH = 'checkout';

    public function __construct(
        private readonly SiteRenderer $renderer,
        private readonly SiteIdentity $identity,
        private readonly Breadcrumbs $breadcrumbs,
    ) {}

    /**
     * @param  string  $view  `billing.layouts.app`'i genişleten görünüm
     * @param  array<string, mixed>  $data  Görünüm verisi
     * @param  array<string, string>  $alternates  Dil => adres: dil değiştiricinin hedefleri (dile bağlı olmayan sayfada boş)
     */
    public function render(Request $request, string $view, string $title, ?string $description, array $data = [], array $alternates = [], int $status = 200): Response
    {
        $locale = app()->getLocale();

        $seo = new PageSeoInput(
            path: '/'.self::PATH.'/',
            locale: $locale,
            type: 'page',
            canonicalUrl: $this->identity->url(route('billing.checkout', [], false)),
            noindex: true,
            nofollow: true,
            variables: array_filter(['title' => $title, 'excerpt' => $description]),
            robotsExtra: ['noarchive'],
        );

        // Yolun son basamağı imzasız ödeme adresidir: ödeme bağlantısı sayfasının imzalı adresi hiçbir yere yazılmaz.
        $breadcrumbs = [$this->breadcrumbs->home($locale), ['name' => $title, 'url' => $this->identity->url(route('billing.checkout', [], false))]];

        $page = new SitePage($view, $data, $seo, breadcrumbs: $breadcrumbs, alternates: $alternates, status: $status, cacheable: false);

        return $this->renderer->render($request, new SiteContext($locale, self::PATH), $page);
    }
}
