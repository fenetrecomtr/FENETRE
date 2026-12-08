<?php

namespace App\Http\Controllers\Billing\Middleware;

use App\Http\Controllers\Billing\CheckoutLocale;
use App\Http\Responses\CheckoutPageRenderer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * İmzalı ödeme adresi denetimi: imza yoksa, bozuksa ya da süresi dolmuşsa siparişe dair hiçbir bilgi göstermeden "bağlantı
 * geçersiz" sayfası (403) döner. Neden (imza ya da süre) ayrıştırılmaz; sayfa yeni sipariş ve iletişim yolu sunar. Dil, bağlantıdaki `lang` sorgusundan, oturumdan ya da tarayıcı tercihinden gelir (sipariş okunmadığı için siparişin dili bilinmez).
 */
final class RequireCheckoutLink
{
    public function __construct(
        private readonly CheckoutLocale $locales,
        private readonly CheckoutPageRenderer $pages,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasValidSignature()) {
            return $next($request);
        }

        $this->locales->apply($request, $request->query('lang'));

        return $this->pages->render(
            $request,
            'billing.checkout.link-invalid',
            __('site_checkout.link_invalid.title'),
            __('site_checkout.link_invalid.description'),
            status: 403,
        );
    }
}
