// İnceleme turu 3, içerik ve çizim: karşılaştırma seçici şeridi, üst barda tek etkin kök, Markdown ikizlerinin içeriği ve
// arama sonuçlarında ham yol yerine yer izi.
import { expect, test, watchErrors } from '../support/fixtures.js';
import { artisan } from '../support/artisan.js';

/** Yatay taşma (piksel). */
const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

/** Bir çevirinin dildeki değeri. */
const line = (locale, key) => JSON.parse(artisan(['e2e:lang', locale, key]).trim());

test.describe('karşılaştırma seçici şeridi', () => {
    for (const width of [360, 1024, 1440, 3840]) {
        test(`seçiciler hizalı ve matristen boşlukla ayrılır: ${width}px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('/karsilastirma/', { waitUntil: 'networkidle' });
            test.skip(await page.locator('.site-compare-form').count() === 0, 'Test verisinde seçilecek ikinci para birimi ya da dönem yok.');

            const layout = await page.evaluate(() => {
                const box = (element) => element.getBoundingClientRect();
                const controls = [...document.querySelectorAll('.site-compare-form :is(select, button[type="submit"])')].map(box);
                const title = box(document.querySelector('#compare-table-title'));

                return {
                    tops: controls.map((control) => Math.round(control.top)),
                    lefts: controls.map((control) => Math.round(control.left)),
                    heights: controls.map((control) => Math.round(control.height)),
                    gap: title.top - Math.max(...controls.map((control) => control.bottom)),
                };
            });

            if (width >= 1024) {
                expect(new Set(layout.tops).size).toBe(1);
            } else {
                expect(new Set(layout.lefts).size).toBe(1);
            }
            expect(Math.min(...layout.heights)).toBeGreaterThanOrEqual(32);
            expect(layout.gap).toBeGreaterThan(0);
            expect(await overflow(page)).toBeLessThanOrEqual(1);
        });
    }

    test('ilk grup her lisansa dahil çekirdektir', async ({ page }) => {
        await page.goto('/karsilastirma/', { waitUntil: 'networkidle' });
        test.skip(await page.locator('.ui-pricing-compare-table').count() === 0, 'Test verisinde karşılaştırma satırı yok.');

        await expect(page.locator('.ui-pricing-compare-group').first()).toHaveText(line('tr', 'site_catalog.plan.core_label'), { ignoreCase: true });
    });
});

test.describe('üst barda tek etkin kök', () => {
    for (const path of ['/iletisim/', '/de/kontakt/', '/erp/', '/crm/', '/moduller/uretim/']) {
        test(`${path}`, async ({ page }) => {
            const errors = watchErrors(page);
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(path, { waitUntil: 'networkidle' });

            const marks = await page.evaluate(() => {
                const nav = document.querySelector('.ui-header-nav');

                return {
                    roots: nav.querySelectorAll('.ui-nav-disclosure[data-active], a.ui-nav-link[aria-current="page"]').length,
                    current: nav.querySelectorAll('a[aria-current="page"]').length,
                    foot: nav.querySelectorAll('.ui-mega-foot a[aria-current]').length,
                };
            });

            expect(marks.roots).toBe(1);
            expect(marks.current).toBeLessThanOrEqual(1);
            expect(marks.foot).toBe(0);
            errors.assertClean();
        });
    }
});

test.describe('Markdown ikizi ve arama', () => {
    test('liste ve veri sayfalarının ikizi başlıktan ibaret değildir, iç değer taşımaz', async ({ request }) => {
        for (const path of ['/sikca-sorulan-sorular.md', '/blog.md', '/moduller.md', '/fiyatlandirma.md', '/iletisim.md']) {
            const response = await request.get(path);
            expect(response.status(), path).toBe(200);
            const lines = (await response.text()).split('\n').filter((text) => text.trim() !== '');
            expect(lines.length, path).toBeGreaterThan(3);
            expect(lines.filter((line) => /\bv1\b/.test(line)), path).toEqual([]);
        }
    });

    test('sonuç satırında ham yol yazılmaz', async ({ page }) => {
        await page.goto('/search/?q=stok', { waitUntil: 'networkidle' });
        const rows = await page.locator('.site-search-result').allInnerTexts();
        test.skip(rows.length === 0, 'Test dizininde sonuç yok.');

        for (const row of rows) {
            expect(row).not.toMatch(/(^|\s)\/[a-z0-9-]+\//);
        }
    });
});
