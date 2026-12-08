<?php

namespace App\Http\Controllers\Billing;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Ödeme formunun ve imza hatası sayfasının dilini seçer. Sıra: açıkça istenen dil (`lang`), oturumda hatırlanan dil, tarayıcı
 * dil tercihi, uygulama ana dili. İstenen dil oturumda hatırlanır; böylece ödeme formunda dil değiştiren ziyaretçi
 * form yeniden çizilirken ya da sipariş sonrası başka ödeme sayfasında dilini kaybetmez. Sipariş sayfaları dili siparişten alır.
 */
final class CheckoutLocale
{
    private const SESSION_KEY = 'checkout.locale';

    /** Yanıtın dilini ayarlar ve ayarlanan dili döndürür. */
    public function apply(Request $request, mixed $requested = null): string
    {
        $explicit = $this->supported($requested);
        $remembered = $request->hasSession() ? $this->supported($request->session()->get(self::SESSION_KEY)) : null;

        $locale = $explicit
            ?? $remembered
            ?? $request->getPreferredLanguage($this->codes())
            ?? (string) config('locales.default');

        if ($explicit !== null && $request->hasSession()) {
            $request->session()->put(self::SESSION_KEY, $explicit);
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $locale;
    }

    /** @return list<string> */
    private function codes(): array
    {
        return array_keys((array) config('locales.supported'));
    }

    private function supported(mixed $locale): ?string
    {
        return is_string($locale) && in_array($locale, $this->codes(), true) ? $locale : null;
    }
}
