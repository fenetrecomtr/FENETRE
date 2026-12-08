<?php

namespace App\Support\Lang;

use App\Site\Routing\SiteUrlPolicy;
use Closure;

/**
 * Bir sayfanın desteklenen dillerdeki alternatif adreslerini (hreflang) üretir.
 * Adres stratejisi çağıranın elindedir: dil başına URL üreten bir Closure verilir.
 */
final class Hreflang
{
    public const X_DEFAULT = 'x-default';

    /**
     * @param  Closure(string): (string|null)  $urlForLocale  Dil kodu => mutlak adres; sayfanın o dilde karşılığı yoksa null.
     * @return list<array{hreflang: string, href: string}> Desteklenen diller sırasıyla, sonda x-default (varsayılan dilin adresi).
     */
    public static function alternates(Closure $urlForLocale): array
    {
        $alternates = [];

        foreach (Locales::codes() as $locale) {
            $href = $urlForLocale($locale);

            if (is_string($href) && $href !== '') {
                $alternates[] = ['hreflang' => $locale, 'href' => $href];
            }
        }

        $default = collect($alternates)->firstWhere('hreflang', Locales::default());

        if ($default !== null) {
            $alternates[] = ['hreflang' => self::X_DEFAULT, 'href' => $default['href']];
        }

        return $alternates;
    }

    /**
     * Site adres şemasına göre kısayol: ana dil öneksiz, diğer diller `/{dil}/` önekli (`SiteUrlPolicy`).
     *
     * @return list<array{hreflang: string, href: string}>
     */
    public static function prefixed(string $baseUrl, string $path = ''): array
    {
        $base = rtrim($baseUrl, '/');
        $policy = app(SiteUrlPolicy::class);

        return self::alternates(fn (string $locale): string => $base.$policy->path($locale, $path));
    }
}
