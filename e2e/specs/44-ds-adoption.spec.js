// Tasarım sistemi benimsenme kapısı (kural R13): gerçek ürün sayfalarında GÖRÜNÜR her metin düğümünün hesaplanmış yazı boyutu, yazı
// ailesi ve köşe yarıçapı token kümesinde olmalıdır. Statik kurallar (tests/Architecture/DesignSystemAdoptionTest.php) dinamik sınıfı,
// betiğin eklediği düğümleri ve panelden gelen içeriği göremez; bu kapı onları çalışma zamanında yakalar.
import { expect, test } from '../support/fixtures.js';

const ROUTES = ['/', '/blog/', '/iletisim/', '/search/', '/giris/', '/support'];
const WIDTHS = [390, 1440];

/** Kompakt tip ölçeği (px): tokens.css `--text-*`; ölçek her ekranda aynıdır. */
const FONT_SIZES = [12, 13, 14, 16, 18, 20];
const FONT_FAMILY = /Geist|ui-monospace|SF Mono|SFMono|Menlo|Consolas|Liberation Mono|monospace/;
const RADIUS_TOKENS = ['--radius-xs', '--radius-sm', '--radius-md', '--radius-lg', '--radius-xl', '--radius-full'];

for (const route of ROUTES) {
  for (const width of WIDTHS) {
    test(`${route} ${width}px: hesaplanmış stil token kümesinde`, async ({ page }) => {
      await page.setViewportSize({ width, height: 900 });
      const response = await page.goto(route, { waitUntil: 'networkidle' });
      test.skip(response?.status() === 404, 'Rota bu kurulumda yok.');
      await page.evaluate(() => document.fonts.ready);

      const offenders = await page.evaluate(({ sizes, family, radiusTokens }) => {
        const root = document.documentElement;
        // Yarıçap token'ları `calc()` olabilir: bir sonda öğeyle piksel karşılığı çözülür.
        const probe = document.createElement('div');
        document.body.append(probe);
        const radii = new Set([0]);
        for (const token of radiusTokens) {
          probe.style.setProperty('border-top-left-radius', `var(${token})`);
          radii.add(parseFloat(getComputedStyle(probe).borderTopLeftRadius));
        }
        probe.remove();

        const out = [];
        const label = (el) => `${el.tagName.toLowerCase()}${el.className && typeof el.className === 'string' ? `.${el.className.trim().split(/\s+/)[0]}` : ''}`;

        for (const el of root.querySelectorAll('body *')) {
          if (!el.checkVisibility?.()) continue;
          const style = getComputedStyle(el);
          const hasText = [...el.childNodes].some((node) => node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '');

          // SVG çizimlerinin (sahne, sistem haritası) yazısı viewBox birimiyle ölçeklenir: hesaplanmış `font-size` ekran pikseli değildir; okunurluk ayrıca ölçülür.
          if (hasText && !el.closest('svg')) {
            if (!sizes.includes(parseFloat(style.fontSize))) out.push(`${label(el)} font-size ${style.fontSize}`);
            if (!new RegExp(family).test(style.fontFamily)) out.push(`${label(el)} font-family ${style.fontFamily}`);
          }

          for (const corner of ['borderTopLeftRadius', 'borderTopRightRadius', 'borderBottomLeftRadius', 'borderBottomRightRadius']) {
            const value = style[corner];
            // Yüzde (daire) ve çok büyük değer (hap) kasıtlıdır; diğerleri token yarıçaplarından biri olmalı.
            if (value.endsWith('%') || parseFloat(value) >= 999) continue;
            if (!radii.has(parseFloat(value))) out.push(`${label(el)} ${corner} ${value}`);
          }
        }

        return [...new Set(out)];
      }, { sizes: FONT_SIZES, family: FONT_FAMILY.source, radiusTokens: RADIUS_TOKENS });

      expect(offenders, `${route} @${width}`).toEqual([]);
    });
  }
}
