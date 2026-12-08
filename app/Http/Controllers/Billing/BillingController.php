<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use Carbon\Carbon;

/** Ödeme ve portal denetleyicilerinin ortak tabanı: dil seçimi. */
abstract class BillingController extends Controller
{
    /** Yanıtın dilini ayarlar; desteklenmeyen kod yok sayılır. */
    protected function useLocale(?string $locale): string
    {
        if ($locale !== null && array_key_exists($locale, (array) config('locales.supported'))) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
        }

        return app()->getLocale();
    }

    /** İstek başlığından (`Accept-Language`) desteklenen en uygun dil; yoksa uygulama varsayılanı. */
    protected function preferredLocale(): string
    {
        return request()->getPreferredLanguage(array_keys((array) config('locales.supported'))) ?? (string) config('locales.default');
    }
}
