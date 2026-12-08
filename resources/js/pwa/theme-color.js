/**
 * <meta name="theme-color"> değerini Filament'in koyu mod sınıfıyla (html.dark) senkron tutar.
 * Medya sorgulu çift meta işletim sistemi tercihini izler; kullanıcı panelde modu elle değiştirince
 * her iki meta da seçilen moda göre güncellenir.
 */

export function syncThemeColor(config) {
    const root = document.documentElement;
    const metas = [...document.querySelectorAll('meta[name="theme-color"]')];

    if (metas.length === 0) {
        return;
    }

    const apply = () => {
        const color = root.classList.contains('dark') ? config.themeColorDark : config.themeColor;
        metas.forEach((meta) => meta.setAttribute('content', color));
    };

    apply();
    new MutationObserver(apply).observe(root, { attributes: true, attributeFilter: ['class'] });
}
