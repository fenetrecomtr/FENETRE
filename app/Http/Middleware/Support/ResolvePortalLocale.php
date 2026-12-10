<?php

namespace App\Http\Middleware\Support;

use App\Site\Routing\SiteUrlPolicy;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genel destek portalının dilini seçer. URL'de dil öneki yoktur (yollar dil-nötr); sıra: `?lang=` ile açık seçim
 * (oturumda tutulur) -> daha önce seçilen dil -> tarayıcı tercihi -> sitenin ana dili.
 */
final class ResolvePortalLocale
{
    public const SESSION_KEY = 'support_portal_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys((array) config('locales.supported'));
        $chosen = $request->query('lang');

        if (is_string($chosen) && in_array($chosen, $supported, true)) {
            $request->session()->put(self::SESSION_KEY, $chosen);
        }

        $locale = $request->session()->get(self::SESSION_KEY)
            ?? $this->browserLocale($request, $supported)
            ?? app(SiteUrlPolicy::class)->defaultLocale();

        if (! in_array($locale, $supported, true)) {
            $locale = (string) config('app.locale');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    /**
     * Tarayıcının dil tercihi yalnız gerçek bir eşleşme varsa kullanılır (`en-US` -> `en`). Eşleşme yoksa null döner ve
     * sitenin ana dili devreye girer; Symfony'nin "ilk desteklenen dile düş" davranışı varsayılan dili ezmesin.
     *
     * @param  list<string>  $supported
     */
    private function browserLocale(Request $request, array $supported): ?string
    {
        foreach ($request->getLanguages() as $language) {
            $base = strtolower(explode('-', str_replace('_', '-', $language))[0]);

            if (in_array($base, $supported, true)) {
                return $base;
            }
        }

        return null;
    }
}
