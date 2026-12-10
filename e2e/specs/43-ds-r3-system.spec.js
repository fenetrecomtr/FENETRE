// Üçüncü inceleme turunun tasarım sistemi ölçütleri (gerçek tarayıcı): dokunma hedefleri, kabuk hizası, karşılaştırma tablosunun
// sütun adları ve telefon yerleşimi, büyütülmüş yazıda sekme çubuğu ve katalogdaki kullanım parçacıkları.
import AxeBuilder from '@axe-core/playwright';
import { devices } from '@playwright/test';
import { artisan } from '../support/artisan.js';
import { expect, test, watchErrors } from '../support/fixtures.js';
import { openCustomerPage } from '../support/accounts.js';

/** Yatay taşma (piksel). */
const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

/** Etkin dokunma alanı (görünmez büyütme dahil) 44px altında kalan hedefler: merkezden `elementFromPoint` ile ölçülür. */
const smallTargets = (page, selector) => page.evaluate((query) => [...document.querySelectorAll(query)]
    .filter((node) => node.checkVisibility({ visibilityProperty: true }))
    .flatMap((node) => {
        node.scrollIntoView({ block: 'center', inline: 'nearest' });
        const box = node.getClientRects()[0];
        const centre = { x: box.x + box.width / 2, y: box.y + box.height / 2 };
        const reach = (dx, dy) => {
            let steps = 0;

            while (steps < 40 && node.contains(document.elementFromPoint(centre.x + dx * (steps + 1), centre.y + dy * (steps + 1)))) steps += 1;

            return steps;
        };
        const width = reach(-1, 0) + reach(1, 0) + 1;
        const height = reach(0, -1) + reach(0, 1) + 1;

        return width < 44 || height < 44 ? [`${node.textContent.trim().slice(0, 40)}: ${width}x${height}`] : [];
    }), selector);

test.describe('dokunma hedefleri (R3-301)', () => {
    const pages = [
        ['/iletisim/', '.ui-contact-item dd > a, .ui-dl-detail > a, .ui-footer-list a'],
        ['/fiyatlandirma/', '.ui-plan-features a, .ui-footer-list a'],
        ['/blog/', 'main a.ui-chip, .ui-footer-list a'],
    ];

    for (const [url, selector] of pages) {
        test(`dokunmatikte her hedef en az 44x44: ${url}`, async ({ browser, baseURL }) => {
            const context = await browser.newContext({ ...devices['Pixel 7'], viewport: { width: 375, height: 812 }, baseURL, locale: 'tr-TR', serviceWorkers: 'block' });
            const page = await context.newPage();
            await page.goto(url, { waitUntil: 'networkidle' });
            // Sabit katmanlar (onay, kurulum, sekme çubuğu) ölçümü örtmesin: hedefin kendi alanı sınanır.
            // İçerik güvenlik politikası satır içi stil etiketini engeller; katmanlar nesne modeli üzerinden gizlenir.
            await page.evaluate(() => document.querySelectorAll('.ui-consent, .ui-install, .ui-lang-suggest, .ui-tabbar, .ui-header')
                .forEach((layer) => layer.style.setProperty('display', 'none', 'important')));

            expect(await page.locator(selector).count()).toBeGreaterThan(0);
            expect(await smallTargets(page, selector)).toEqual([]);
            await context.close();
        });
    }
});

test.describe('müşteri kabuğu hizası (R3-302)', () => {
    const edges = async (page, width) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/_design/navigation', { waitUntil: 'networkidle' });

        return page.evaluate(() => {
            // Katalog örneği çerçevesinden çıkarılıp gövdeye konur: kabuk portaldaki gibi tam genişlikte ölçülür.
            const shell = document.querySelector('#appshell .ui-app-shell');
            const footer = document.querySelector('.ui-page-frame > footer.ui-footer');
            footer.before(shell);
            const start = (node) => (node && node.getClientRects().length ? node.getBoundingClientRect().left + parseFloat(getComputedStyle(node).paddingLeft) : null);

            return {
                brand: document.querySelector('.ui-header-brand').getBoundingClientRect().left,
                sidebar: start(shell.querySelector('.ui-sidebar')),
                footer: start(footer.querySelector('.ui-footer-inner')),
            };
        });
    };

    for (const width of [1024, 1440, 3840]) {
        test(`kenar çubuğu marka ve alt bilgiyle aynı çizgidedir: ${width}px`, async ({ page }) => {
            const found = await edges(page, width);

            expect(Math.abs(found.sidebar - found.brand)).toBeLessThanOrEqual(1);
            expect(Math.abs(found.sidebar - found.footer)).toBeLessThanOrEqual(1);
            expect(await overflow(page)).toBeLessThanOrEqual(0);
        });
    }

    test('gerçek müşteri alanında kenar çubuğu marka ve alt bilgiyle aynı çizgidedir', async ({ page }) => {
        await openCustomerPage(page, 'profile');

        for (const width of [1024, 1440, 3840]) {
            await page.setViewportSize({ width, height: 900 });
            const found = await page.evaluate(() => {
                const start = (node) => node.getBoundingClientRect().left + parseFloat(getComputedStyle(node).paddingLeft);

                return {
                    brand: document.querySelector('.ui-header-brand').getBoundingClientRect().left,
                    sidebar: start(document.querySelector('.ui-app-shell .ui-sidebar')),
                    footer: start(document.querySelector('.ui-page-frame > footer.ui-footer .ui-footer-inner')),
                };
            });

            expect(Math.abs(found.sidebar - found.brand), `marka @${width}`).toBeLessThanOrEqual(1);
            expect(Math.abs(found.sidebar - found.footer), `alt bilgi @${width}`).toBeLessThanOrEqual(1);
            expect(await overflow(page), `taşma @${width}`).toBeLessThanOrEqual(0);
        }
    });

    test('lg altında kenar çubuğu basılmaz', async ({ page }) => {
        expect((await edges(page, 900)).sidebar).toBeNull();
    });
});

test.describe('plan karşılaştırma (R3-303, R3-304)', () => {
    test('sütun başlığının adı yalnız plan adı ve öneri işaretidir', async ({ page }) => {
        await page.goto('/_design/preview/pricing', { waitUntil: 'networkidle' });
        const table = page.locator('.ui-pricing-compare-table').first();
        const headers = await table.locator('thead th.ui-pricing-compare-plan').evaluateAll((cells) => cells.map((cell) => cell.innerText.replace(/\s+/g, ' ').trim()));
        const offers = await table.locator('thead td.ui-pricing-compare-offer a').allInnerTexts();
        const snapshot = await table.locator('thead').ariaSnapshot();

        expect(headers.length).toBeGreaterThan(1);

        // Teklif bağlantısı başlık hücresinde değildir; metni de sütun adına bütün sözcük olarak girmez ("Başla", "Başlangıç" ile karışmaz).
        await expect(table.locator('thead th :is(a, button)')).toHaveCount(0);
        expect(offers.length).toBeGreaterThan(0);

        for (const offer of offers) {
            const word = new RegExp(`(^|[\\s"])${offer.trim().replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}($|[\\s"])`, 'u');

            for (const name of snapshot.match(/columnheader "[^"]*"/g)) expect(name).not.toMatch(word);
        }

        expect(snapshot).not.toMatch(/columnheader "[^"]*\d[^"]*"/);
        const results = await new AxeBuilder({ page }).include('.ui-pricing-compare-table').analyze();
        expect(results.violations).toEqual([]);
    });

    for (const width of [360, 375, 430]) {
        test(`telefonda iki plan sütunu tamamen görünür: ${width}px @cross`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });
            await page.goto('/_design/preview/pricing', { waitUntil: 'networkidle' });
            const state = await page.locator('.ui-pricing-compare-scroll').first().evaluate((frame) => {
                const bounds = frame.getBoundingClientRect();
                const plans = [...frame.querySelectorAll('thead th.ui-pricing-compare-plan')].map((cell) => cell.getBoundingClientRect());
                const spilled = [...frame.querySelectorAll('thead .ui-button, thead .ui-pricing-compare-price')]
                    .filter((node) => node.getBoundingClientRect().right > node.closest('th, td').getBoundingClientRect().right + 1).length;

                return { visible: plans.filter((box) => box.left >= bounds.left - 1 && box.right <= bounds.right + 1).length, spilled };
            });

            expect(state.visible).toBeGreaterThanOrEqual(2);
            expect(state.spilled).toBe(0);
            expect(await overflow(page)).toBeLessThanOrEqual(0);
        });
    }
});

test.describe('büyütülmüş yazıda sekme çubuğu (R3-305)', () => {
    for (const url of ['/', '/de/']) {
        test(`"Daha Fazla" 320px ve 32px yazıda görünümdedir: ${url}`, async ({ page }) => {
            const session = await page.context().newCDPSession(page);
            await session.send('Page.enable');
            await session.send('Page.setFontSizes', { fontSizes: { standard: 32, fixed: 32 } });
            await page.setViewportSize({ width: 320, height: 640 });
            await page.goto(url, { waitUntil: 'networkidle' });
            const more = page.locator('.ui-tabbar-more > summary');

            await expect(more).toBeInViewport({ ratio: 1 });
            expect(await more.evaluate((node) => {
                const box = node.getBoundingClientRect();

                return node.contains(document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2));
            })).toBe(true);
            await expect(more).toHaveAccessibleName(/\S/);
            expect(await overflow(page)).toBeLessThanOrEqual(0);
        });
    }
});

test.describe('kullanım parçacıkları (R3-307)', () => {
    test('parçacık katalog sayfasında gösterilir ve aynı dosyadan çizilir', async ({ page }) => {
        const errors = watchErrors(page);
        await page.goto('/_design/components/dialog', { waitUntil: 'networkidle' });

        await expect(page.locator('#snippet pre code')).toContainText('<x-ui.dialog id="demo-edit"');
        await page.locator('#snippet [data-sg-snippet="dialog"] button').first().click();
        await expect(page.locator('dialog#demo-edit')).toBeVisible();
        errors.assertClean();
    });

    for (const family of ['app-shell', 'header', 'tab-bar', 'section-pricing-compare', 'toaster']) {
        test(`sayfa düzeyi parçacık kendi sayfasında ihlalsiz çizilir: ${family}`, async ({ page }) => {
            const errors = watchErrors(page);
            const response = await page.goto(`/_design/components/${family}?view=usage`, { waitUntil: 'networkidle' });

            expect(response.status()).toBe(200);
            await expect(page.locator('[data-sg-snippet]')).toHaveCount(1);
            expect((await new AxeBuilder({ page }).analyze()).violations).toEqual([]);
            errors.assertClean();
        });
    }
});

test.describe('esnek satırda sayfalama', () => {
    for (const width of [1280, 375]) {
        test(`sayfalama sayfasında hedef boyutu ihlali yoktur: ${width}px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });
            await page.goto('/_design/components/pagination', { waitUntil: 'networkidle' });

            expect((await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag22aa', 'best-practice']).analyze()).violations).toEqual([]);
            expect(await overflow(page)).toBeLessThanOrEqual(0);
        });
    }
});
