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
}
