<?php

namespace App\Http\Responses;

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Billing\Portal\PortalNavigation;
use App\Site\Rendering\Breadcrumbs;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Rendering\SiteRenderer;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Seo\Data\PageSeoInput;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Müşteri alanı sayfalarını sitenin TEK render hattından (`SiteRenderer`) geçirir: üst bar, alt bilgi, PWA ve SEO etiketleri
 * panelden gelen veriyle aynı kabukta çizilir. Sayfalar kişiye özeldir: önbelleğe ve dizine girmez. Müşteri ve hesap
 * istek niteliklerinden gelir (`AuthenticateCustomer`).
 */
final class PortalPageRenderer
{
    public function __construct(
        private readonly SiteRenderer $renderer,
        private readonly SiteUrlPolicy $policy,
        private readonly PortalNavigation $navigation,
        private readonly Breadcrumbs $breadcrumbs,
        private readonly AccountUrls $urls,
        private readonly CustomerAreaUrls $area,
    ) {}

    /**
     * @param  string  $current  Etkin sekme anahtarı (`PortalNavigation::TABS`).
     * @param  array<string, mixed>  $data
     * @param  list<array{name: string, url: string}>  $parents  Sekme ile sayfa arasındaki ara ekmek kırıntıları (ör. Destek > Talep)
     */
    public function account(Request $request, string $current, string $view, string $title, array $data = [], array $parents = []): Response
    {
        /** @var Customer $customer */
        $customer = $request->attributes->get('customer');
        /** @var CustomerAccount $account */
        $account = $request->attributes->get('customerAccount');
        $locale = app()->getLocale();
        $home = $this->area->url('home', $locale);
        $contextPath = $this->area->root($locale);
        $area = ['name' => __('site_customer_area.crumb'), 'url' => $home];
        $trail = $current === 'overview' ? [$area] : [$area, ...$parents, ['name' => $title, 'url' => $request->url()]];
        $context = new SiteContext($locale, $contextPath, null, 'billing_portal', [], false);

        return $this->renderer->render($request, $context, new SitePage(
            view: $view,
            data: [
                ...$data,
                'title' => $title,
                'customer' => $customer,
                'account' => $this->navigation->build($customer, $account, $current),
                'logoutUrl' => $this->urls->url('logout', $locale),
                'areaUrls' => $this->area,
            ],
            seo: new PageSeoInput(
                path: $this->policy->path($locale, $contextPath),
                locale: $locale,
                title: $title,
                canonicalUrl: $this->area->path('home', $locale),
                noindex: true,
                nofollow: true,
                robotsExtra: ['noarchive'],
            ),
            breadcrumbs: [$this->breadcrumbs->home($locale), ...$trail],
            cacheable: false,
        ));
    }
}
