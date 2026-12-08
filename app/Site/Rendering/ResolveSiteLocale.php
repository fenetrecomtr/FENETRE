<?php

namespace App\Site\Rendering;

use App\Site\Routing\SiteUrlPolicy;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Genel site isteğinin dilini URL'den belirler. Site dili kullanıcı profilinden bağımsızdır: her dil kendi adresindedir;
 * böylece yanıtlar çerezsiz ve tam sayfa önbelleğine uygun kalır.
 *
 * Dil, yol ilk parçasından çıkarılır: ilk parça ana dil dışı bir destek dili ise o dil (kalan yol dil köküne göredir),
 * değilse ana dil (yolun tamamı). Çözüm istek özniteliklerine yazılır (`LOCALE`, `PATH`); `SiteRoute` ile kayıtlı
 * uçlarda dil ayrıca `siteLocale` rota parametresidir ve aynı değeri taşır.
 */
final class ResolveSiteLocale
{
    /** İstek özniteliği: çözülen dil. */
    public const LOCALE = 'site.locale';

    /** İstek özniteliği: dil köküne göre normalleşmiş yol (küçük harf, kenar eğik çizgisiz). */
    public const PATH = 'site.path';

    public function __construct(private readonly SiteUrlPolicy $policy) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Yinelenen adres yüzeyi: `//` içeren ya da büyük harfli yol kanonik değildir; sayfa önbelleğinden de ÖNCE (bu
        // ara katman önbellekten önce çalışır) 404 verilir. Eğik çizgisiz adres etkilenmez (yönlendirmesiz 200).
        $rawPath = rawurldecode($request->getPathInfo());
        abort_if(str_contains($rawPath, '//') || $rawPath !== mb_strtolower($rawPath), 404);

        [$locale, $path] = $this->policy->split($request->decodedPath());

        $request->attributes->set(self::LOCALE, $locale);
        $request->attributes->set(self::PATH, $path);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);

        if (! $response->headers->has('Content-Language')) {
            $response->headers->set('Content-Language', $locale);
        }

        return $response;
    }
}
