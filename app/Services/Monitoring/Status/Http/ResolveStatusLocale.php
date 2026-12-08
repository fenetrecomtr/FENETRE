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

        $requested = (string) $request->query(self::QUERY, '');
        $locale = in_array($requested, $supported, true)
            ? $requested
            : ($request->getPreferredLanguage($supported) ?? $this->site->defaultLocale());

        app()->setLocale($locale);
        $request->attributes->set('status.locale', $locale);

        $response = $next($request);
        $response->headers->set('Vary', 'Accept-Language');

        return $response;
    }
}
