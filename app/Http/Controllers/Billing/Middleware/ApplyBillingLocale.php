<?php

namespace App\Http\Controllers\Billing\Middleware;

use App\Http\Controllers\Billing\CheckoutLocale;
use App\Models\Billing\Order;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ödeme rotalarında dili denetleyiciden ÖNCE uygular: sunucu doğrulama iletileri (Form Request) ve hız
 * sınırı sayfası (429) da ziyaretçinin dilinde çıkar. Ara katman öncelik listesinde hız sınırından öncedir (bkz.
 * bootstrap/app.php), yani rota parametreleri henüz modele bağlanmamıştır.
 *
 * Sıra: imzalı sipariş adresinde kaydın dili; ödeme formunda `lang`, hatırlanan dil, tarayıcı tercihi; diğer
 * sayfalarda `lang` ya da tarayıcı tercihi. İmzasız adreste hiçbir kayıt okunmaz (var/yok sızdırılmaz).
 */
final class ApplyBillingLocale
{
    /** Rota parametresi => dili taşıyan model. */
    private const OWNERS = ['order' => Order::class];

    public function __construct(private readonly CheckoutLocale $checkout) {}

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->ownerLocale($request);

        if ($locale === null && $request->routeIs('billing.checkout*')) {
            $this->checkout->apply($request, $request->input('lang'));

            return $next($request);
        }

        $requested = $request->query('lang');
        $locale ??= is_string($requested) && $this->supported($requested) ? $requested : $request->getPreferredLanguage($this->codes());
        $locale ??= (string) config('locales.default');

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    /** İmzalı adresteki siparişin desteklenen dili. */
    private function ownerLocale(Request $request): ?string
    {
        foreach (self::OWNERS as $parameter => $model) {
            $value = $request->route($parameter);

            if ($value === null || ! $request->hasValidSignature()) {
                continue;
            }

            $locale = $value instanceof Model ? $value->getAttribute('locale') : $model::query()->where('public_id', (string) $value)->value('locale');

            return is_string($locale) && $this->supported($locale) ? $locale : null;
        }

        return null;
    }

    private function supported(string $locale): bool
    {
        return in_array($locale, $this->codes(), true);
    }

    /** @return list<string> */
    private function codes(): array
    {
        return array_keys((array) config('locales.supported'));
    }
}
