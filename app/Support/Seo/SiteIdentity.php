<?php

namespace App\Support\Seo;

use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Lang\Locales;

/**
 * Site kimliği: ad, mutlak adres ve diller. Tüm SEO/GEO çıktıları marka ve alan adını buradan alır;
 * kodda sabit değer yoktur (GeneralSettings, yoksa uygulama adresi).
 */
final class SiteIdentity
{
    public function __construct(
        public readonly GeneralSettings $general,
        public readonly SeoSettings $seo,
    ) {}

    public function name(): string
    {
        return $this->general->site_name;
    }

    public function brand(): string
    {
        return $this->general->brand_name;
    }

    /** Sondaki eğik çizgisiz kök adres. */
    public function baseUrl(): string
    {
        return rtrim($this->general->site_url ?: (string) config('app.url'), '/');
    }

    /** Verilen yolu mutlak adrese çevirir; zaten mutlaksa dokunmaz. */
    public function url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return $this->baseUrl().($path === '' ? '' : '/'.ltrim($path, '/'));
    }

    /** Sitenin kendi mutlak adresini kök göreli yola indirir; başka sunucuya giden adrese dokunmaz. */
    public function relativeUrl(string $url): string
    {
        $base = parse_url($this->baseUrl());
        $target = parse_url($url);

        if (! is_array($base) || ! is_array($target) || ! isset($target['host'])
            || strcasecmp($target['host'], $base['host'] ?? '') !== 0 || ($target['port'] ?? null) !== ($base['port'] ?? null)) {
            return $url;
        }

        return '/'.ltrim($target['path'] ?? '', '/')
            .(isset($target['query']) ? '?'.$target['query'] : '')
            .(isset($target['fragment']) ? '#'.$target['fragment'] : '');
    }

    /** Ana dil: URL önekisiz dil ve hreflang `x-default` hedefi. Tek kaynak yapılandırmadır (`config/locales.php`). */
    public function defaultLocale(): string
    {
        return (string) config('locales.default');
    }

    /** @return list<string> */
    public function locales(): array
    {
        return Locales::codes();
    }

    /**
     * Ayardaki çok dilli değeri (dil => metin) çözer; istenen dil yoksa varsayılan dile, o da yoksa boşa düşer.
     *
     * @param  array<string, string>  $values
     */
    public function localized(array $values, string $locale): string
    {
        return trim((string) ($values[$locale] ?? $values[$this->defaultLocale()] ?? ''));
    }
}
