<?php

namespace App\Http\Responses;

use App\Services\Accounts\AccountUrls;
use App\Site\Catalog\Data\ModuleOffer;
use App\Site\Catalog\ModuleCatalog;
use App\Site\Rendering\Breadcrumbs;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Rendering\SiteRenderer;
use App\Support\Seo\Data\PageSeoInput;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hesap ekranlarını sitenin TEK render hattından geçirir (marka, dil listesi, PWA ve SEO etiketleri panel verisidir).
 * Sayfalar dizinlenmez ve önbelleğe girmez. Jeton taşıyan ekranlarda dil değiştirici ve kanonik adres jetonsuzdur.
 */
final class AccountPageRenderer
{
    /** Görsel panelde gösterilen en çok modül adı. */
    private const SHOWCASE_MODULES = 5;

    public function __construct(
        private readonly SiteRenderer $renderer,
        private readonly AccountUrls $urls,
        private readonly Breadcrumbs $breadcrumbs,
        private readonly ModuleCatalog $modules,
    ) {}

    /**
     * @param  string  $page  Ekran anahtarı (`AccountUrls::PAGES`).
     * @param  array<string, mixed>  $data
     * @param  string|null  $languagePage  Dil değiştiricinin hedef ekranı (jetonlu ekranlarda güvenli karşılık).
     */
    public function render(Request $request, string $page, string $view, string $title, array $data = [], int $status = 200, ?string $languagePage = null): Response
    {
        $locale = $this->urls->locale();
        $path = $this->urls->path($page, $locale);
        $context = new SiteContext($locale, trim($this->urls->slug($page, $locale), '/'), null, 'account', [], false);
        $alternates = [];

        foreach ($this->urls->locales() as $code) {
            $alternates[$code] = $this->urls->path($languagePage ?? $page, $code);
        }

        return $this->renderer->render($request, $context, new SitePage(
            view: $view,
            data: [
                ...$data,
                'title' => $title,
                'urls' => $this->urls,
                'showcase' => array_slice(array_map(fn (ModuleOffer $module): string => $module->name, $this->modules->offers($context)), 0, self::SHOWCASE_MODULES),
            ],
            seo: new PageSeoInput(path: $path, locale: $locale, title: $title, canonicalUrl: $path, noindex: true, nofollow: true, robotsExtra: ['noarchive']),
            breadcrumbs: [$this->breadcrumbs->home($locale), ['name' => $title, 'url' => $this->urls->url($page, $locale)]],
            alternates: $alternates,
            status: $status,
            cacheable: false,
        ));
    }
}
