// Üçüncü inceleme turunun müşteri alanı, ödeme, destek, durum ve uygulama (PWA) ölçütleri (gerçek tarayıcı): hizmet
// çalışanının sorgulu ve silinmiş sayfaları, 360px yerleşimi ve dokunma hedefleri, ödeme onayının sırası, oturum süresi.
import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '../support/fixtures.js';
import { artisan } from '../support/artisan.js';
import { resetRateLimits } from '../support/auth.js';
import { t } from '../support/lang.js';
import { AREA_PAGES, openCustomerPage } from '../support/accounts.js';

const PHONE = { viewport: { width: 360, height: 800 }, hasTouch: true, isMobile: true };

/** Hizmet çalışanı sayfayı denetleyene dek bekler. */
async function controlled(page, url) {
    await page.goto(url, { waitUntil: 'load' });
    await page.evaluate(() => navigator.serviceWorker.ready);
    await page.reload({ waitUntil: 'load' });
    await expect.poll(() => page.evaluate(() => Boolean(navigator.serviceWorker.controller))).toBe(true);
}

/** Sayfa önbelleklerinde bu yolun saklı kopyası var mı? */
const stored = (page, path) => page.evaluate(async (wanted) => {
    const names = (await caches.keys()).filter((name) => name.includes('-site-pages-'));

    for (const name of names) {
        if (await (await caches.open(name)).match(location.origin + wanted)) return true;
    }

    return false;
}, path);

/** Etkin dokunma alanının yüksekliği (görünmez büyütme dahil), merkezden `elementFromPoint` ile. */
const hitHeights = (page, selector) => page.locator(selector).evaluateAll((nodes) => nodes
    .filter((node) => node.checkVisibility({ visibilityProperty: true }))
    .map((node) => {
        node.scrollIntoView({ block: 'center' });
        const box = node.getClientRects()[0];
        const centre = { x: box.x + box.width / 2, y: box.y + box.height / 2 };
        const reach = (direction) => {
            let steps = 0;

            while (steps < 40 && node.contains(document.elementFromPoint(centre.x, centre.y + direction * (steps + 1)))) steps += 1;

            return steps;
        };

        return reach(-1) + reach(1) + 1;
    }));

/** Öğenin tek satırda durup durmadığı: metin parçalarının kapladığı farklı satır sayısı. */
const lineCounts = (page, selector) => page.locator(selector).evaluateAll((nodes) => nodes
    .filter((node) => node.checkVisibility())
    .map((node) => {
        const range = document.createRange();
        range.selectNodeContents(node);

        return new Set([...range.getClientRects()].map((rect) => Math.round(rect.top))).size;
    }));

const headingOrder = async (page) => (await new AxeBuilder({ page }).withRules(['heading-order']).analyze()).violations;

test.describe('hizmet çalışanı: sorgulu ve silinmiş sayfalar (R3-104)', () => {
    test('çevrimdışı sorgulu adres sorgusuz sayfanın kopyasını göstermez', async ({ page, context }) => {
        await controlled(page, '/blog/');
        await expect.poll(() => stored(page, '/blog/')).toBe(true);
        await context.setOffline(true);

        await page.goto('/blog/?utm_source=posta');
        await expect(page.locator('main h1')).toBeVisible();
        await expect(page.locator('[data-reload-online]')).toHaveCount(0);

        // Çevrimdışı sayfa en sonda açılır: tarayıcı taklidi ondan ayrılırken `online` olayı üretir, sayfa da kendini yeniler.
        await page.goto('/blog/?page=2');
        await expect(page.locator('[data-reload-online]')).toBeVisible();
        await context.setOffline(false);
    });

    test('silinen sayfanın saklı kopyası atılır', async ({ page, context }) => {
        const gone = '/silinmis-sayfa-ornegi/';
        await controlled(page, '/');
        await page.evaluate(async (path) => {
            const name = (await caches.keys()).find((entry) => entry.includes('-site-pages-'));
            const headers = { 'content-type': 'text/html; charset=utf-8', 'x-sw-stored-at': String(Date.now()) };
            await (await caches.open(name)).put(location.origin + path, new Response('<!doctype html><title>Old</title><p id="old-copy">old</p>', { headers }));
        }, gone);

        expect((await page.goto(gone)).status()).toBe(404);
        await expect.poll(() => stored(page, gone)).toBe(false);

        await context.setOffline(true);
        await page.goto(gone);
        await expect(page.locator('#old-copy')).toHaveCount(0);
        await expect(page.locator('[data-reload-online]')).toBeVisible();
        await context.setOffline(false);
    });
});

test.describe('360px cilası (R3-113)', () => {
    test.use(PHONE);
    test.beforeEach(() => resetRateLimits());

    test.describe('durum sayfası açıkken', () => {
        test.beforeAll(() => artisan(['e2e:status-page', 'on']));
        test.afterAll(() => artisan(['e2e:status-page', 'off']));

        test('destek yan sütunundaki kart başlıkları aynı hizadadır', async ({ page }) => {
            await page.goto('/support?lang=de', { waitUntil: 'networkidle' });
            const lefts = await page.locator('main aside .ui-card h2').evaluateAll((titles) => titles.map((title) => Math.round(title.getBoundingClientRect().left)));

            expect(lefts.length).toBeGreaterThan(1);
            expect(new Set(lefts).size).toBe(1);
        });

        test('durum grubu rozeti içerik genişliğindedir', async ({ page }) => {
            for (const width of [360, 1440]) {
                await page.setViewportSize({ width, height: 800 });
                await page.goto('/status?lang=de', { waitUntil: 'networkidle' });
                const badges = await page.locator('main .ui-card-header .ui-badge').evaluateAll((nodes) => nodes.map((badge) => {
                    const content = document.createRange();
                    content.selectNodeContents(badge);
                    const style = getComputedStyle(badge);
                    const frame = parseFloat(style.paddingLeft) + parseFloat(style.paddingRight) + parseFloat(style.borderLeftWidth) + parseFloat(style.borderRightWidth);

                    return badge.getBoundingClientRect().width - content.getBoundingClientRect().width - frame;
                }));

                expect(badges.length, `@${width}`).toBeGreaterThan(0);
                expect(Math.max(...badges), `@${width}`).toBeLessThanOrEqual(2);
            }
        });

        test('durum gün tablosunda tarih tek satırdır; akış ve olay bağlantıları 44px hedeftir', async ({ page }) => {
            await page.goto('/status?lang=de', { waitUntil: 'networkidle' });
            // Yalnız içerikteki açılır bölümler: üst bardaki menü açılırsa sayfayı örter ve ölçüm anlamsız olur.
            await page.locator('main details').evaluateAll((items) => items.forEach((item) => { item.open = true; }));
            // Açılır bölümün içeriği geçişle görünür olur; ölçüm görünürlükten sonra yapılır.
            await expect.poll(() => page.locator('time.status-day').first().evaluate((day) => day.checkVisibility({ visibilityProperty: true }))).toBe(true);
            const lines = await lineCounts(page, 'time.status-day');

            expect(lines.length).toBeGreaterThan(0);
            expect(Math.max(...lines)).toBe(1);

            const heights = await hitHeights(page, '.status-feeds a, main article h3 a');
            expect(heights.length).toBeGreaterThan(0);
            expect(Math.min(...heights)).toBeGreaterThanOrEqual(44);
        });
    });

    test('lisans anahtarı tek satır, plan değiştirme düğmesi 44px hedeftir', async ({ page }) => {
        // Plan değiştirme formu en az bir plan satışa açıkken çizilir.
        artisan(['e2e:sell-plan']);
        await openCustomerPage(page, 'invoices');
        const tab = async (route) => page.goto(await page.locator(`a[href$="/hesabim/${AREA_PAGES[route]}/"]`).first().getAttribute('href'), { waitUntil: 'networkidle' });

        await tab('licenses');
        const keys = await lineCounts(page, '.account-license .ui-key');
        expect(keys.length).toBeGreaterThan(0);
        expect(Math.max(...keys)).toBe(1);

        await tab('subscription');
        const heights = await hitHeights(page, '.account-plan-form button[type="submit"]');

        expect(heights.length).toBeGreaterThan(0);
        expect(Math.min(...heights)).toBeGreaterThanOrEqual(44);
    });
});

test.describe('müşteri alanı (R3-112, R3-114)', () => {
    test('boş sekmelerde başlık sırası atlanmaz', async ({ page }) => {
        await openCustomerPage(page, 'profile');
        const pages = await Promise.all(['subscription', 'invoices', 'history', 'licenses'].map((route) => page.locator(`a[href$="/hesabim/${AREA_PAGES[route]}/"]`).first().getAttribute('href')));

        for (const url of pages) {
            await page.goto(url, { waitUntil: 'networkidle' });
            expect(await headingOrder(page), url).toEqual([]);
        }
    });

    test('müşteri alanından betiksiz çıkılır ve alan yeniden giriş ister', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL, javaScriptEnabled: false });
        const page = await context.newPage();
        await openCustomerPage(page, 'profile');

        await page.locator('.account-exit form button[type="submit"]:visible').first().click();
        await expect(page).toHaveURL(/\/giris\/$/);
        await page.goto('/hesabim/profil/');
        await expect(page).toHaveURL(/\/(giris|en\/login)\/$/);
        await context.close();
    });
});

test.describe('ödeme sayfası (R3-115, R3-116)', () => {
    let plan;

    test.beforeAll(() => {
        plan = artisan(['e2e:sell-plan']).trim();
    });
    test.beforeEach(() => resetRateLimits());

    test('başlık bandının zemini diğer yardımcı sayfalarla aynıdır', async ({ page }) => {
        const band = async (url) => {
            await page.goto(url, { waitUntil: 'networkidle' });

            return page.locator('main .ui-page-header').first().evaluate((heading) => getComputedStyle(heading).backgroundColor);
        };

        expect(await band(`/checkout?plan=${plan}&lang=tr`)).toBe(await band('/support?lang=tr'));
    });

    for (const width of [1024, 1440]) {
        test(`${width}px genişlikte koşul onayı ödeme düğmesinden önce ve hemen üstündedir`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto(`/checkout?plan=${plan}&lang=de`, { waitUntil: 'networkidle' });
            const consent = page.locator('input[type="checkbox"][form="checkout-form"]').first();
            const place = page.locator('[data-checkout-place]');
            const above = await consent.boundingBox();
            const below = await place.boundingBox();
            const domOrder = await consent.evaluate((box) => Boolean(box.compareDocumentPosition(document.querySelector('[data-checkout-place]')) & Node.DOCUMENT_POSITION_FOLLOWING));

            expect(domOrder).toBe(true);
            expect(above.y).toBeLessThan(below.y);
            expect(above.x).toBeGreaterThanOrEqual(below.x - 1);
            expect(above.x).toBeLessThan(below.x + below.width);
        });
    }
});
