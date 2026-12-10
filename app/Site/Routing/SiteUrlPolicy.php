<?php

namespace App\Site\Routing;

/**
 * Genel sitenin URL şemasının TEK kaynağı.
 *
 * Kurallar (kullanıcı kararı):
 *  - Ana dil (`config('locales.default')`) ÖNEKSİZDİR: `/`, `/iletisim/`. Diğer diller önekli: `/en/`, `/en/contact/`.
 *    `/tr/...` biçimi hiç yoktur; bu adresler sıradan 404'tür (yönlendirme yok).
 *  - Üretilen her sayfa adresi küçük harfli ve sonu `/` ile biter. Dosya benzeri yollar (`feed.xml`, `x.md`) bunun dışındadır.
 *  - Gelen istekte eğik çizgisiz adres aynı sayfaya çözülür (`split`); büyük harfli ya da `//` içeren adres kanonik olmadığından
 *    `ResolveSiteLocale` tarafından bilinçli olarak 404 verilir.
 *
 * Ana dil yalnız kurulum yapılandırmasından okunur (`APP_LOCALE`; rota kaydı veritabanına gitmez). Panelde ayrı bir ana dil
 * ayarı tutulmaz: canonical, hreflang, site haritası, `.md` ikizleri, dil değiştirici ve manifest hep bu değere uyar.
 */
final class SiteUrlPolicy
{
    /** Ana dil: URL öneki taşımayan dil. */
    public function defaultLocale(): string
    {
        return (string) config('locales.default');
    }

    /** @return list<string> Desteklenen tüm diller. */
    public function locales(): array
    {
        return array_keys((array) config('locales.supported'));
    }

    /** @return list<string> Öneki olan (ana dil dışındaki) diller. */
    public function prefixedLocales(): array
    {
        return array_values(array_diff($this->locales(), [$this->defaultLocale()]));
    }

    public function isDefault(string $locale): bool
    {
        return $locale === $this->defaultLocale();
    }

    /** Rota `where` kalıbı: yalnız ana dil dışındaki dil kodları (`en|de|fr|nl`). */
    public function prefixPattern(): string
    {
        return implode('|', array_map('preg_quote', $this->prefixedLocales()));
    }

    /**
     * Dilin içindeki yolu site yoluna çevirir: ana dil `/iletisim/`, diğer diller `/en/contact/`; dil kökü `/` ve `/en/`.
     * Dosya benzeri yolun (son parçada `.` var) sonuna eğik çizgi eklenmez.
     */
    public function path(string $locale, string $path = ''): string
    {
        $path = PathNormalizer::normalize($path);
        $prefix = $this->isDefault($locale) ? '' : '/'.$locale;

        if ($path === '') {
            return $prefix.'/';
        }

        return $prefix.'/'.$path.($this->isFileLike($path) ? '' : '/');
    }

    /** Markdown ikizinin yolu: `/iletisim.md`, `/en/contact.md`; dil kökü `/index.md`, `/en/index.md`. */
    public function markdownPath(string $locale, string $path = ''): string
    {
        $path = PathNormalizer::normalize($path);
        $prefix = $this->isDefault($locale) ? '' : '/'.$locale;

        return $prefix.'/'.($path === '' ? 'index' : $path).'.md';
    }

    /**
     * İstek yolunu (dil, dil köküne göre yol) çiftine ayırır. İlk parça ana dil dışı bir destek diliyse o dil ve kalan yol;
     * değilse ana dil ve yolun tamamı. Yol normalleşir (küçük harf, tekil eğik çizgi, kenar eğik çizgisiz).
     *
     * @return array{0: string, 1: string}
     */
    public function split(string $requestPath): array
    {
        $path = PathNormalizer::normalize($requestPath);
        $segments = explode('/', $path, 2);

        if (in_array($segments[0], $this->prefixedLocales(), true)) {
            return [$segments[0], $segments[1] ?? ''];
        }

        return [$this->defaultLocale(), $path];
    }

    /** Dosya benzeri yol mu (son parçada nokta var: `robots.txt`, `a.md`, `app.js`)? Sayfa çözümüne girmez. */
    public function isFileLike(string $path): bool
    {
        return str_contains((string) basename($path), '.');
    }

    /** Kanonik biçim: küçük harf, tekil eğik çizgi, başta `/`, (dosya benzeri değilse) sonda `/`. */
    public function canonicalPath(string $path): string
    {
        [$locale, $rest] = $this->split($path);

        return $this->path($locale, $rest);
    }
}
