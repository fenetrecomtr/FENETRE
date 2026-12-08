<?php

namespace App\Site\Catalog;

use App\Site\Settings\SiteSettings;

/**
 * Fiyat dipnotu: panelde (`SiteSettings.price_note`) dil başına girilen metin; dilde yoksa ana dildekine, o da yoksa
 * "fiyatlar KDV hariçtir" varsayılanına düşer. Fiyatlar net gösterildiği için dipnot her zaman vardır.
 */
final class PriceNote
{
    public function __construct(private readonly SiteSettings $settings) {}

    public function text(string $locale): string
    {
        $notes = $this->settings->price_note;
        $note = trim((string) ($notes[$locale] ?? $notes[(string) config('locales.default')] ?? ''));

        return $note !== '' ? $note : __('site_catalog.tax_note', [], $locale);
    }
}
