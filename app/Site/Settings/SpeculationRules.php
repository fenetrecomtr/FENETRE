<?php

namespace App\Site\Settings;

use App\Support\Panel\PanelPath;

/**
 * Sayfa ön getirme kuralları (Speculation Rules). Panelden `speculation_rules = moderate` seçiliyse site düzeni bu betiği basar.
 *
 *  - Yalnız `prefetch` (ön çizim yok), `moderate` hevesle (bağlantıya yönelince) ve yalnız aynı köken.
 *  - Yan etkili ya da kişiye özel adresler dışlanır: ayrılmış ilk yol parçaları (panel, ödeme, müşteri alanı, destek, durum,
 *    formlar...), form ve arama uçlarının dil önekli adresleri, sorgulu adresler, yeni sekme ve indirme bağlantıları.
 *  - İçerik yalnız yapılandırmaya bağlıdır; bu yüzden İçerik Güvenliği Politikası özetle (hash) izinler ve tam sayfa
 *    önbelleğindeki sayfalar isteğe özgü değer taşımaz (`ContentSecurityPolicy::forPublic`).
 */
final class SpeculationRules
{
    /** Dil önekiyle de kayıtlı olan dışlanacak uçlar (`SiteRoute`). */
    private const LOCALIZED_SEGMENTS = ['forms', 'search'];

    /** `<script type="speculationrules">` gövdesi (JSON). */
    public static function json(): string
    {
        $paths = [];

        foreach (PanelPath::sharedSegments() as $segment) {
            array_push($paths, "/{$segment}", "/{$segment}/*");
        }

        $locales = implode('|', array_diff(array_map('strval', array_keys((array) config('locales.supported'))), [(string) config('locales.default')]));

        if ($locales !== '') {
            foreach (self::LOCALIZED_SEGMENTS as $segment) {
                array_push($paths, "/:locale({$locales})/{$segment}", "/:locale({$locales})/{$segment}/*");
            }
        }

        // Hesap ekranlarının dil önekli adresleri (öneksiz olanlar ayrılmış parçalardadır).
        $accounts = implode('|', array_unique(array_merge(...array_values(array_map('array_values', (array) config('accounts.slugs'))))));

        if ($locales !== '' && $accounts !== '') {
            array_push($paths, "/:locale({$locales})/:account({$accounts})", "/:locale({$locales})/:account({$accounts})/*");
        }

        return json_encode(['prefetch' => [[
            'source' => 'document',
            'eagerness' => 'moderate',
            'where' => ['and' => [
                ['href_matches' => '/*'],
                ['not' => ['href_matches' => $paths]],
                ['not' => ['selector_matches' => '[href*="?"], [target="_blank"], [download], [rel~="external"]']],
            ]],
        ]]], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** Betiğin CSP `script-src` özet kaynağı. */
    public static function cspSource(): string
    {
        return "'sha256-".base64_encode(hash('sha256', self::json(), true))."'";
    }
}
