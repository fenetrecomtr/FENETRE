<?php

namespace App\Site\Rendering\Chrome;

use App\Site\Routing\SiteUrlPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Dil değiştirici girdileri. Her desteklenen dil için:
 *  - bulunulan dil: geçerli sayfanın kendi adresi,
 *  - sayfanın yayımda olduğu dil: sayfanın o dildeki karşılığı (`SitePage::$alternates`, hreflang ile aynı kaynak),
 *  - çevirisi olmayan dil: o dilin ana sayfası; `translated=false` olduğu için arayüz bunu görünür biçimde açıklar.
 *
 * Dili sorguyla seçen alanlarda (ödeme, müşteri alanı, destek, durum) yollar dil-nötrdür: bulunulan dil dahil
 * HER giriş aynı sayfanın `?lang=` adresidir; dil öneki üretilmez.
 */
final class LanguageList
{
    public function __construct(private readonly SiteUrlPolicy $policy) {}

    /**
     * @param  array<string, string>  $alternates  Dil => site yolu (sayfanın yayımda olduğu diller).
     * @param  string  $current  Bulunulan dil.
     * @param  string  $currentPath  Geçerli sayfanın kanonik site yolu.
     * @param  Request|null  $request  Dili sorguyla seçen alanları tanımak için geçerli istek.
     * @return list<array{locale: string, label: string, href: string, current: bool, translated: bool}>
     */
    public function build(array $alternates, string $current, string $currentPath, ?Request $request = null): array
    {
        $queryLinks = $request === null ? null : $this->queryLocaleLinks($request, $alternates);
        $items = [];

        foreach ((array) config('locales.supported') as $locale => $name) {
            $locale = (string) $locale;
            $isCurrent = $locale === $current;
            $translated = $queryLinks !== null || $isCurrent || isset($alternates[$locale]);

            $items[] = [
                'locale' => $locale,
                'label' => (string) $name,
                'href' => $queryLinks[$locale] ?? ($isCurrent ? $currentPath : ($alternates[$locale] ?? $this->policy->path($locale))),
                'current' => $isCurrent,
                'translated' => $translated,
            ];
        }

        return $items;
    }

    /**
     * Ana dil kökünde (`/`) gösterilecek dil önerisi adayları: sayfanın gerçekten çevrildiği diğer diller.
     * Başka sayfalarda ve ana dil dışındaki dillerde öneri yoktur.
     *
     * @param  list<array{locale: string, label: string, href: string, current: bool, translated: bool}>  $languages
     * @return list<array{locale: string, label: string, href: string}>
     */
    public function suggestions(array $languages, string $locale, string $path): array
    {
        if ($path !== '' || ! $this->policy->isDefault($locale)) {
            return [];
        }

        $suggestions = [];

        foreach ($languages as $language) {
            if (! $language['current'] && $language['translated']) {
                $suggestions[] = ['locale' => $language['locale'], 'label' => $language['label'], 'href' => $language['href']];
            }
        }

        return $suggestions;
    }

    /**
     * Dili `?lang=` ile seçen, yolu dil-nötr alanların (yapılandırma: `site.language_switcher`) dil başına adresi.
     *
     *  - Her dil aynı sayfanın `?lang=xx` adresidir; çağıranın verdiği karşılıklar önceliklidir, eksik olan dil geçerli
     *    yoldan kurulur. Alanın güvenli sorgu parametreleri (örneğin plan seçimi) korunur.
     *  - İmzalı ya da belirteçli adres ve GET olmayan yanıt başka dile TAŞINMAZ (imza adresin tamamını kapsar): diğer
     *    diller alanın giriş sayfasına gider; bulunulan dil sayfanın kendi adresidir.
     *
     * @param  array<string, string>  $alternates  Çağıranın verdiği dil => adres karşılıkları.
     * @return array<string, string>|null Dil => adres; istek bu alanlardan birine ait değilse null.
     */
    private function queryLocaleLinks(Request $request, array $alternates): ?array
    {
        $area = $this->queryLocaleArea((string) $request->route()?->getName());

        if ($area === null) {
            return null;
        }

        $locales = array_map('strval', array_keys((array) config('locales.supported')));
        $isRead = $request->isMethod('GET') || $request->isMethod('HEAD');
        $path = $request->getBaseUrl().$request->getPathInfo();

        if (! $isRead || Arr::hasAny($request->query(), (array) config('site.language_switcher.private_query'))) {
            $links = [];

            foreach ($locales as $locale) {
                $landing = Route::has($area['landing']) ? route($area['landing'], ['lang' => $locale], false) : $this->withQuery($path, ['lang' => $locale]);
                $links[$locale] = $isRead && $locale === app()->getLocale() ? $request->getRequestUri() : $landing;
            }

            return $links;
        }

        $kept = Arr::only($request->query(), $area['keep']);
        $links = [];

        foreach ($locales as $locale) {
            $links[$locale] = $this->withQuery($alternates[$locale] ?? $path, ['lang' => $locale] + $kept);
        }

        return $links;
    }

    /** @return array{landing: string, keep: list<string>}|null */
    private function queryLocaleArea(string $route): ?array
    {
        foreach ((array) config('site.language_switcher.areas') as $prefix => $area) {
            if ($route !== '' && Str::startsWith($route, (string) $prefix)) {
                return $area;
            }
        }

        return null;
    }

    /**
     * Adrese yalnız eksik parametreleri ekler (adreste zaten bulunan değer korunur).
     *
     * @param  array<string, mixed>  $parameters
     */
    private function withQuery(string $href, array $parameters): string
    {
        [$path, $query] = array_pad(explode('?', $href, 2), 2, '');
        parse_str($query, $existing);

        return $path.'?'.Arr::query($existing + $parameters);
    }
}
