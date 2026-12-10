<?php

namespace App\Services\Monitoring\Status\Http;

use App\Support\Seo\SiteIdentity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Durum sayfası dilini belirler. Sayfa yolları dil-nötrdür (`/status`); dil sırasıyla `?lang=` parametresinden,
 * tarayıcının `Accept-Language` başlığından, yoksa sitenin varsayılan dilinden seçilir. Yanıt başlığına `Vary`
 * eklenir; böylece paylaşımlı önbellekler diller arasında karışmaz.
 */
final class ResolveStatusLocale
{
    public const QUERY = 'lang';

    public function __construct(private readonly SiteIdentity $site) {}

    public function handle(Request $request, Closure $next): Response
    {
        $supported = $this->site->locales();

        // Dizi biçimli parametre (`?lang[]=x`) metne çevrilmez: dize değilse yok sayılır.
        $requested = $request->query(self::QUERY);
        $requested = is_string($requested) ? $requested : '';
        // Varsayılan dil listenin başındadır: Accept-Language yoksa ya da eşleşme bulunmazsa Symfony ilk dili seçer.
        $ordered = array_values(array_unique([$this->site->defaultLocale(), ...$supported]));
        $locale = in_array($requested, $supported, true)
            ? $requested
            : ($request->getPreferredLanguage($ordered) ?? $this->site->defaultLocale());

        app()->setLocale($locale);
        $request->attributes->set('status.locale', $locale);

        $response = $next($request);
        $response->headers->set('Vary', 'Accept-Language');

        return $response;
    }
}
