<?php

namespace App\Http\Middleware;

use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Accounts\CustomerLinker;
use App\Services\Accounts\CustomerSession;
use App\Services\Accounts\IntendedDestination;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Müşteri alanının kapısı: doğrulanmış ve bir müşteri kaydına bağlı müşteri oturumu ister. Varsayılan koruyucuyu
 * DEĞİŞTİRMEZ (yönetim yetki kuralları ve yazar kolonları müşteri hesabını görmez). Alanın dili hesabın dilidir: başka
 * dilin adresi (`/en/account/` iken hesap Türkçeyse) hesabın dilindeki karşılığına yönlendirilir; oturumsuz ziyaretçi
 * adresin dilindeki giriş ekranına gider. Denetleyiciler hesabı ve kaydı istek niteliklerinden (`customerAccount`, `customer`) alır.
 */
final class AuthenticateCustomer
{
    public function __construct(
        private readonly CustomerSession $sessions,
        private readonly CustomerLinker $linker,
        private readonly IntendedDestination $intended,
        private readonly AccountUrls $urls,
        private readonly CustomerAreaUrls $area,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $account = $this->sessions->current($request);
        $route = $request->route();
        $addressLocale = $route === null ? null : ($this->area->parse($route->getName())[1] ?? null);

        if ($account === null) {
            $this->intended->remember($request);

            return redirect()->away($this->urls->url('login', $addressLocale ?? $this->urls->preferredLocale($request)));
        }

        $locale = $this->urls->locale($account->locale);
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        if (! $account->isVerified()) {
            return redirect()->away($this->urls->url('verify', $locale));
        }

        $customer = $this->linker->link($account);

        if ($customer === null) {
            $this->sessions->logout($request);

            return redirect()->away($this->urls->url('login', $locale))->withErrors(['email' => __('accounts.errors.area_closed')]);
        }

        if ($route !== null && $addressLocale !== null && $addressLocale !== $locale) {
            // Dile bağlı yönlendirme kalıcı değildir; yazma isteği yöntemi ve gövdeyi koruyan 307 ile taşınır.
            return redirect()->away($this->area->counterpart($request, $route, $locale), $request->isMethod('GET') ? 302 : 307);
        }

        $request->attributes->set('customerAccount', $account);
        $request->attributes->set('customer', $customer);

        return $next($request);
    }
}
