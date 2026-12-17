<?php

namespace App\Site\Rendering;

use App\Site\Routing\RouteForwarder;
use App\Site\Routing\SafeLink;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Panel\PanelPath;

/**
 * İçerikte (blok, menü, SEO alanı) saklı bağlantıları yayında kullanılacak biçime çevirir; tüm section eşleyicileri
 * ve menü bunu kullanır.
 *
 *  - Güvenlik: `SafeLink` denetimi; `javascript:`, `data:`, protokol-göreli ve kimlik bilgili adresler elenir (null).
 *  - Site içi yol kanonik biçime gelir: küçük harf, sonda `/`, ana dilde önek yok. Eski `/tr/iletisim` biçimi `/iletisim/` olur,
 *    eğik çizgisiz `/en/contact` `/en/contact/` olur; sorgu ve `#parça` korunur.
 *  - Eski (tarihçedeki) site yolu, içeriğin güncel adresine çevrilir (`RouteForwarder`): adres kuralı değişince metindeki bağlar da güncel kalır.
 *  - Yalın kök bağı (`/`) içeriğin kendi dilinin ana sayfasına gider (`/en/` İngilizce içerikte).
 *  - Dosya benzeri yollar (`/files/a.pdf`) ve site dışı uçlar (`/admin`, `/api`, `/storage`...) olduğu gibi kalır.
 *  - Dış bağlantı `rel="noopener noreferrer"` alır; `mailto:`, `tel:` ve `#sayfa-içi` bağlar dış sayılmaz.
 */
final class SiteLinks
{
    public function __construct(
        private readonly SiteUrlPolicy $policy,
        private readonly RouteForwarder $forwarder,
    ) {}

    /**
     * @param  string|null  $href  İçerikte saklı adres.
     * @param  string  $locale  Bağlantının bulunduğu içeriğin dili (yalın kök bağı bu dilin ana sayfasıdır).
     * @param  bool  $newTab  Yeni sekmede açılsın mı (içerikteki `open_new_tab` seçeneği).
     */
    public function resolve(?string $href, string $locale, bool $newTab = false): ?ResolvedLink
    {
        $href = SafeLink::clean($href);

        if ($href === null) {
            return null;
        }

        if (preg_match('#^https?://#i', $href) === 1) {
            return new ResolvedLink($href, external: true, newTab: $newTab);
        }

        if (str_starts_with($href, '/')) {
            return new ResolvedLink($this->internal($href, $locale), external: false, newTab: $newTab);
        }

        return new ResolvedLink($href, external: false, newTab: $newTab);
    }

    /** Yalnız adres: güvensizse null. */
    public function href(?string $href, string $locale): ?string
    {
        return $this->resolve($href, $locale)?->href;
    }

    private function internal(string $href, string $locale): string
    {
        $suffix = '';

        if (preg_match('/^([^?#]*)([?#].*)$/s', $href, $match) === 1) {
            [$href, $suffix] = [$match[1], $match[2]];
        }

        if ($href === '/') {
            return $this->policy->path($locale).$suffix;
        }

        // Eski biçim: ana dil de öneklenirdi (`/tr/iletisim`); artık ana dilde önek yoktur.
        $href = preg_replace('#^/'.preg_quote($this->policy->defaultLocale(), '#').'(?=/|$)#i', '', $href) ?: '/';
        $segments = explode('/', trim($href, '/'), 3);
        $isReserved = $segments[0] !== '' && in_array(mb_strtolower($segments[0]), PanelPath::reservedSegments(), true)
            && ! in_array(mb_strtolower($segments[0]), $this->policy->locales(), true);

        if ($isReserved || $this->policy->isFileLike($href)) {
            return $href.$suffix;
        }

        $canonical = $this->policy->canonicalPath($href);

        return ($this->forwarder->forward($canonical) ?? $canonical).$suffix;
    }
}
