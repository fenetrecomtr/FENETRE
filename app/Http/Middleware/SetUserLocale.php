<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Arayüz dilini giriş yapmış kullanıcının tercihine göre ayarlar. */
class SetUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('locales.supported'));
        $locale = $request->user()?->locale;

        if (! in_array($locale, $supported, true)) {
            $locale = config('locales.default');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
