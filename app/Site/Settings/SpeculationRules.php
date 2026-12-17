<?php

namespace App\Site\Settings;

use App\Support\Panel\PanelPath;

/**
 * Sayfa ön yükleme kuralları (Speculation Rules). Panelde `speculation_rules` açıksa site düzeni bu betiği basar:
 *
 *  - `moderate`: `prefetch` — bağlantıya yönelince sonraki sayfanın HTML'i önceden iner, tıklamada çizilir.
 *  - `instant`: `prerender` — bağlantıya yönelince (dokunmatikte basınca) sonraki sayfa arka planda TAM çizilir; tıklamada
 *    anında görünür. Desteklemeyen tarayıcılarda (Safari, Firefox) `resources/js/ds/link-warmup.js` aynı kurallarla
 *    sayfayı HTTP önbelleğine ısıtır.
 *  - Her iki kipte `moderate` heves (bağlantıya yönelince) ve yalnız aynı köken.
 *  - Yan etkili ya da kişiye özel adresler dışlanır: ayrılmış ilk yol parçaları (panel, ödeme, müşteri alanı, destek, durum,
 *    formlar...), form ve arama uçlarının dil önekli adresleri, sorgulu adresler, yeni sekme ve indirme bağlantıları.
 *  - İçerik yalnız yapılandırmaya bağlıdır; bu yüzden İçerik Güvenliği Politikası özetle (hash) izinler ve tam sayfa
 *    önbelleğindeki sayfalar isteğe özgü değer taşımaz (`ContentSecurityPolicy::forPublic`).
 */
final class SpeculationRules
{
    /** Dil önekiyle de kayıtlı olan dışlanacak uçlar (`SiteRoute`). */
    private const LOCALIZED_SEGMENTS = ['forms', 'search'];

    /** Panel seçenekleri: kapalı, ön getirme, anında (ön çizim). */
    public const MODES = ['off', 'moderate', 'instant'];

    /** Betiği basan kipler. */
    public static function isActive(string $mode): bool
    {
        return in_array($mode, ['moderate', 'instant'], true);
    }

    /** `<script type="speculationrules">` gövdesi (JSON); `instant` ön çizim, diğerleri ön getirme kuralı üretir. */
    public static function json(string $mode = 'moderate'): string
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

        $rule = [
            'source' => 'document',
            'eagerness' => 'moderate',
            'where' => ['and' => [
                ['href_matches' => '/*'],
                ['not' => ['href_matches' => $paths]],
                ['not' => ['selector_matches' => '[href*="?"], [target="_blank"], [download], [rel~="external"]']],
            ]],
        ];

        // Anında kipinde ön getirme kuralı da basılır: ön çizim yapan tarayıcı (Chrome, Edge) ön çizimi seçer, yalnız ön getirme
        // uygulayan tarayıcı (Safari) aynı kuralla HTML'i önceden indirir.
        $rules = $mode === 'instant' ? ['prerender' => [$rule], 'prefetch' => [$rule]] : ['prefetch' => [$rule]];

        return json_encode($rules, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * Betiğin CSP `script-src` özet kaynakları: basılabilecek her kipin özeti (kip panelden değişse de politika ayardan bağımsız kalır).
     *
     * @return list<string>
     */
    public static function cspSources(): array
    {
        return array_map(
            static fn (string $mode): string => "'sha256-".base64_encode(hash('sha256', self::json($mode), true))."'",
            ['moderate', 'instant'],
        );
    }
}
