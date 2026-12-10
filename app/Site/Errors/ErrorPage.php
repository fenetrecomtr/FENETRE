<?php

namespace App\Site\Errors;

use App\Enums\Cms\PageKind;
use App\Http\Middleware\RequestId;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\Chrome\SiteChrome;
use App\Site\Rendering\ResolveSiteLocale;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Panel\PanelPath;
use App\Support\Pwa\HeadData;
use App\Support\Pwa\PwaSurface;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\Templates\TemplateRenderer;
use Illuminate\Http\Request;
use Throwable;

/**
 * Hata sayfalarının görünüm modelini kurar.
 *
 * İki bağlam vardır:
 *  - Site bağlamı (`site.*` rotaları): tam site düzeni; üst bar, menüler ve alt bilgi panelden gelir. 404/410'da ek olarak
 *    arama kutusu ve ana bölümler gösterilir; 404'te panelde `PageKind::NotFound` sayfası yayımlıysa başlık ve metin ondan okunur.
 *  - Diğer her şey (panel, API, webhook, rotası çözülemeyen istek, bakım kipi): sade düzen, bağımsız tek dosya CSS.
 *
 * Site düzeni veritabanına dayanır; kurulamazsa (veritabanı kesintisi gibi) sessizce sade düzene dönülür ki hata sayfası
 * kendisi hata vermesin.
 */
final class ErrorPage
{
    /** Kendi metni olan durum kodları; diğerleri genel 4xx/5xx metnini kullanır. */
    private const KNOWN = [403, 404, 410, 419, 429, 500, 503];

    /** İçerik bulunamadı/kaldırıldı: arama ve ana bölümler sunulur. */
    private const RECOVERY = [404, 410];

    /** Aynı adrese yeniden gitmenin anlamlı olduğu geçici durumlar. */
    private const RETRYABLE = [419, 429, 500, 503];

    /** Sayfa yakalayıcı rotanın adı (`routes/site.php`). */
    private const CATCH_ALL_ROUTE = 'site.page';

    /** Sade düzenin adı (`resources/views/errors/layout.blade.php`). */
    public const PLAIN_LAYOUT = 'errors.layout';

    /** Site düzeninin adı. */
    private const SITE_LAYOUT = 'site.layouts.app';

    public function __construct(
        private readonly Request $request,
        private readonly SiteChrome $chrome,
        private readonly HeadData $pwa,
        private readonly SiteUrlPolicy $policy,
        private readonly TemplateRenderer $templates,
    ) {}

    /** Durum koduna karşılık gelen metin anahtarı (`ops_errors.<anahtar>`): `404`, `4xx`, `5xx`. */
    public static function copyKey(int $status): string
    {
        return match (true) {
            in_array($status, self::KNOWN, true) => (string) $status,
            $status >= 500 => '5xx',
            default => '4xx',
        };
    }

    public function describe(int $status): ErrorView
    {
        $this->adoptUrlLocale();

        $reference = $this->request->headers->get(RequestId::HEADER);

        if ($this->isSiteContext()) {
            try {
                return $this->forSite($status, $reference);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $this->plain($status, $reference);
    }

    /**
     * Dil çözümünden önce düşen yanıtlar (CSRF 419, yöntem 405, hız sınırı 429, bakım kipi 503) site dili ara katmanına
     * hiç ulaşmaz; bu yüzden uygulama dili ana dilde kalırdı. Yolun ilk parçası ana dil dışı bir site dilini
     * adlandırıyorsa (`/de/...`) hata sayfası o dille çizilir; aksi halde uygulama dili korunur (panel, API, ana dil).
     */
    private function adoptUrlLocale(): void
    {
        if ($this->request->attributes->has(ResolveSiteLocale::LOCALE)) {
            return;
        }

        [$locale] = $this->policy->split($this->request->decodedPath());

        if (in_array($locale, $this->policy->prefixedLocales(), true)) {
            app()->setLocale($locale);
        }
    }

    /**
     * İstek, genel site rotalarından biri tarafından mı karşılanıyor? Sayfa yakalayıcı (`site.page`) her bilinmeyen adresi
     * karşıladığından, ilk parçası panel/API/teknik uç olarak ayrılmış adresler (`/admin/x`, `/api/x`, `/build/x`) site sayılmaz.
     */
    private function isSiteContext(): bool
    {
        $name = (string) $this->request->route()?->getName();

        if (! str_starts_with($name, 'site.')) {
            return false;
        }

        return $name !== self::CATCH_ALL_ROUTE
            || ! in_array(strtolower((string) $this->request->segment(1)), PanelPath::reservedSegments(), true);
    }

    private function plain(int $status, ?string $reference): ErrorView
    {
        $copy = self::copyKey($status);

        return new ErrorView(
            status: $status,
            title: __('ops_errors.'.$copy.'.title'),
            message: __('ops_errors.'.$copy.'.message'),
            reference: $reference,
            layout: self::PLAIN_LAYOUT,
            layoutData: [],
        );
    }

    private function forSite(int $status, ?string $reference): ErrorView
    {
        $locale = $this->locale();
        $path = (string) $this->request->attributes->get(ResolveSiteLocale::PATH, '');
        $copy = self::copyKey($status);
        $custom = $status === 404 ? $this->notFoundPage($locale) : null;

        $title = $custom['title'] ?? __('ops_errors.'.$copy.'.title');
        $message = ($custom['message'] ?? '') !== '' ? $custom['message'] : __('ops_errors.'.$copy.'.message');
        $chrome = $this->chrome->build($this->context($locale, $path), $this->shell($status, $locale, $path));

        return new ErrorView(
            status: $status,
            title: $title,
            message: $message,
            reference: $reference,
            layout: self::SITE_LAYOUT,
            layoutData: [
                'chrome' => $chrome,
                'pwa' => $this->pwa->for(PwaSurface::Site),
                'title' => $this->templates->render('%title% %sep% %site_name%', ['title' => (string) $title], $locale),
                'robots' => 'noindex, nofollow',
            ],
            homeUrl: $chrome['brand']['home'],
            retryUrl: $this->retryUrl($status),
            recovery: in_array($status, self::RECOVERY, true) ? $this->recovery($chrome) : null,
        );
    }

    /** İstek dili: ara katmanın çözdüğü dil; çözülmediyse `adoptUrlLocale()` sonrası uygulama dili. */
    private function locale(): string
    {
        $locale = (string) $this->request->attributes->get(ResolveSiteLocale::LOCALE, app()->getLocale());

        return in_array($locale, $this->policy->locales(), true) ? $locale : $this->policy->defaultLocale();
    }

    private function context(string $locale, string $path): SiteContext
    {
        return new SiteContext($locale, $path, null, 'error', (array) $this->request->query());
    }

    /** Kabuk verisi (`SiteChrome`) için gereken en küçük sayfa nesnesi: içerik karşılığı olmadığından dil alternatifi yoktur. */
    private function shell(int $status, string $locale, string $path): SitePage
    {
        return new SitePage(
            view: 'errors.page',
            data: [],
            seo: new PageSeoInput(path: $this->policy->path($locale, $path), locale: $locale, noindex: true, nofollow: true),
            status: $status,
            cacheable: false,
        );
    }

    /**
     * Panelde yayımlanmış "404" sayfasının dildeki başlığı ve metni; sayfa ya da çevirisi yoksa null (dil dosyası kullanılır).
     *
     * @return array{title: string, message: string}|null
     */
    private function notFoundPage(string $locale): ?array
    {
        $page = Page::query()->where('kind', PageKind::NotFound->value)->first();
        $translation = $page?->publishedTranslationFor($locale);

        if (! $translation instanceof PageTranslation || trim($translation->title) === '') {
            return null;
        }

        return ['title' => $translation->title, 'message' => trim((string) $translation->summary)];
    }

    /** Yalnız GET isteklerinde ve geçici durumlarda: mutlak adres (sunucunun güvenilir ana makine adıyla) kullanılır. */
    private function retryUrl(int $status): ?string
    {
        if (! $this->request->isMethod('GET') || ! in_array($status, self::RETRYABLE, true)) {
            return null;
        }

        return $this->request->fullUrl();
    }

    /**
     * Arama ve ana bölümler: arama ucu kabuk verisinden (kayıtlı değilse yok), bölümler üst bar menüsünden (adresi olan ögeler).
     *
     * @param  array<string, mixed>  $chrome
     * @return array{search: string|null, sections: list<array{label: string, href: string}>}
     */
    private function recovery(array $chrome): array
    {
        $sections = [];

        foreach ($chrome['header']['items'] as $item) {
            if (filled($item['href'] ?? null)) {
                $sections[] = ['label' => (string) $item['label'], 'href' => (string) $item['href']];
            }
        }

        return ['search' => $chrome['header']['search'], 'sections' => $sections];
    }
}
