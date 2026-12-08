<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hesap ekranları: dil adresten gelir (hız sınırı ve doğrulama iletileri de o dildedir); yanıt kişiye özeldir, hiçbir
 * yerde ara belleklenmez, dizine girmez ve adresi (jeton taşıyabilir) başka siteye sızmaz.
 */
final class AccountPage
{
    public function handle(Request $request, Closure $next, string $locale): Response
    {
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
