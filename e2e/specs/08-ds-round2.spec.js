// İkinci inceleme turunun yerleşim ve akış ölçütleri (gerçek tarayıcı): katman sırası, taşma, düzen kayması, yazdırma,
// büyütülmüş tarayıcı yazısı, hizmet çalışanı altında tek istek ve müşteri alanı akışları.
import fs from 'node:fs';
import path from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import { expect, test, watchErrors } from '../support/fixtures.js';
import { artisan } from '../support/artisan.js';
import { resetRateLimits } from '../support/auth.js';
import { RUN_DIR } from '../support/env.js';
import { t } from '../support/lang.js';
import { openCustomerPage } from '../support/accounts.js';

/** Yatay taşma (piksel). */
const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

/** Blog dizinindeki ilk yazının adresi. */
const firstPost = async (page) => {
    await page.goto('/blog/', { waitUntil: 'load' });
    const hrefs = await page.locator('main a[href^="/blog/"], main a[href*="/blog/"]').evaluateAll((links) => links.map((link) => new URL(link.href).pathname));

    return hrefs.find((href) => /^\/blog\/[^/]+\/$/.test(href));
};

/** Modül dizinindeki profil adresleri. */
const modulePages = async (page) => {
    await page.goto('/moduller/', { waitUntil: 'load' });
    const hrefs = await page.locator('main a[href*="/moduller/"]').evaluateAll((links) => links.map((link) => new URL(link.href).pathname));

    return [...new Set(hrefs.filter((href) => /^\/moduller\/[^/]+\/$/.test(href)))];
};

test.describe('katmanlar', () => {
    test('"Daha Fazla" sayfasının bağlantıları onay ve kurulum kartlarının üstündedir', async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 640 });
        await page.goto('/', { waitUntil: 'networkidle' });
        await page.evaluate(() => {
            for (const name of ['ui-consent', 'ui-install']) {
                const card = document.createElement('div');
                card.className = name;
                card.style.minHeight = '16rem';
                card.textContent = name;
                document.body.append(card);
            }
        });
        await page.locator('.ui-tabbar-more > summary').click();

        const covered = await page.locator('.ui-tabbar-sheet-link').evaluateAll((links) => links.filter((link) => {
            link.scrollIntoView({ block: 'nearest' });
            const box = link.getBoundingClientRect();
            const hit = document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2);

            return !link.contains(hit);
        }).map((link) => link.textContent.trim()));

        expect(await page.locator('.ui-tabbar-sheet-link').count()).toBeGreaterThan(0);
        expect(covered).toEqual([]);
    });
});

test.describe('yerleşim ölçütleri @cross', () => {
    test('JavaScript kapalıyken gizli ipuçları 390px sayfayı genişletmez @cross', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL, javaScriptEnabled: false, viewport: { width: 390, height: 800 } });
        const page = await context.newPage();
        await page.goto('/_design/overlays', { waitUntil: 'load' });
        expect(await overflow(page)).toBeLessThanOrEqual(1);
        await context.close();
    });

    for (const width of [360, 768, 1024, 1440]) {
        test(`fiyat seçicileri taşmaz: ${width}px @cross`, async ({ page }) => {
            await page.setViewportSize({ width, height: 800 });
            const pages = ['/fiyatlandirma/', '/en/pricing/', ...(await modulePages(page))];
            expect(pages.length).toBeGreaterThan(2);

            for (const url of pages) {
                await page.goto(url, { waitUntil: 'load' });
                expect(await overflow(page), url).toBeLessThanOrEqual(1);
            }
        });
    }
});

test.describe('ölçülen yerleşim', () => {
    for (const width of [390, 1440]) {
        test(`blog yazısında içindekiler düzen kaydırmaz: ${width}px`, async ({ page }) => {
            const url = await firstPost(page);
            await page.setViewportSize({ width, height: 900 });
            await page.addInitScript(() => {
                window.dsShift = 0;
                new PerformanceObserver((list) => list.getEntries().forEach((entry) => {
                    if (!entry.hadRecentInput) window.dsShift += entry.value;
                })).observe({ type: 'layout-shift', buffered: true });
            });
            await page.goto(url, { waitUntil: 'networkidle' });
            await page.evaluate(() => new Promise((resolve) => requestAnimationFrame(() => setTimeout(resolve, 500))));

            expect(await page.evaluate(() => window.dsShift)).toBeLessThanOrEqual(0.02);
        });
    }

    for (const width of [1024, 1440, 3840]) {
        test(`galeride sonraki ekran görünür kalır: ${width}px`, async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('/erp/', { waitUntil: 'networkidle' });
            const shares = await page.locator('.ui-section-screenshot-gallery-viewport').first().evaluate((viewport) => {
                const frame = viewport.getBoundingClientRect();

                return [...viewport.querySelectorAll('.ui-section-screenshot-gallery-item')].map((item) => {
                    const box = item.getBoundingClientRect();

                    return Math.max(0, Math.min(box.right, frame.right) - Math.max(box.left, frame.left)) / box.width;
                });
            });

            if (shares.length > 2) {
                expect(shares.some((share) => share >= 0.1 && share < 0.99), JSON.stringify(shares)).toBe(true);
            } else {
                expect(shares.every((share) => share > 0.99), JSON.stringify(shares)).toBe(true);
            }
        });
    }

    test('360px: metrik defteri yetim hücre bırakmaz', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 800 });
        // Ana sayfa artık rakam bloğu taşımaz; defter örnekleri stil rehberindedir.
        await page.goto('/_design/sections', { waitUntil: 'networkidle' });
        const columns = await page.locator('[data-section="metrics-ledger"]').first().evaluate((section) => {
            const values = [...section.querySelectorAll('dd, [class*="metrics-ledger-value"]')];

            return { edges: [...new Set(values.map((value) => Math.round(value.getBoundingClientRect().right)))] };
        });

        expect(columns.edges).toHaveLength(1);
    });

    test('360px: tablo başlığı yığılmış tablonun tam genişliğindedir', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 800 });
        await page.goto('/_design/data', { waitUntil: 'networkidle' });
        const gaps = await page.locator('.ui-table[data-stack] .ui-table-caption').evaluateAll((captions) => captions
            .filter((caption) => caption.getBoundingClientRect().width > 1)
            .map((caption) => Math.abs(caption.closest('table').getBoundingClientRect().width - caption.getBoundingClientRect().width)));

        expect(gaps.filter((gap) => gap > 1)).toEqual([]);
    });

    test('son satırında bağlantı olan tablo dikey kaydırma kabı olmaz', async ({ page }) => {
        await page.goto('/_design/data', { waitUntil: 'networkidle' });
        const scrolling = await page.locator('.ui-table').evaluateAll((tables) => tables
            .filter((table) => !table.hasAttribute('data-sticky') && getComputedStyle(table).maxHeight === 'none')
            .filter((table) => table.scrollHeight > table.clientHeight + 1)
            .map((table) => table.textContent.trim().slice(0, 40)));

        expect(scrolling).toEqual([]);
    });

    test('1440px: iki sütunlu alt bilgi eşit izlerde başa hizalıdır', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/', { waitUntil: 'networkidle' });
        const boxes = await page.locator('.ui-footer-columns > *').evaluateAll((columns) => columns.map((column) => {
            const box = column.getBoundingClientRect();

            return { y: box.y, width: box.width };
        }));

        expect(boxes.length).toBeGreaterThanOrEqual(2);
        // Başa hizalı: tüm sütunların üst kenarı aynı çizgidedir.
        expect(Math.max(...boxes.map((box) => box.y)) - Math.min(...boxes.map((box) => box.y))).toBeLessThanOrEqual(1);

        if (boxes.length === 2) {
            expect(Math.abs(boxes[0].width - boxes[1].width)).toBeLessThanOrEqual(1);
        }
    });

    for (const locale of ['de', 'nl']) {
        test(`360px: alt bilgi dil hapları en çok iki sıradır: ${locale}`, async ({ page }) => {
            await page.setViewportSize({ width: 360, height: 800 });
            await page.goto(`/${locale}/`, { waitUntil: 'networkidle' });
            const rows = await page.locator('footer a[hreflang]').evaluateAll((links) => new Set(links.map((link) => Math.round(link.getBoundingClientRect().top))).size);

            expect(rows).toBeGreaterThan(0);
            expect(rows).toBeLessThanOrEqual(2);
        });
    }

    for (const url of ['/erp/', '/crm/']) {
        test(`kapanış bilgi kutusu başlıklarla aynı sol kenardadır: ${url}`, async ({ page }) => {
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto(url, { waitUntil: 'networkidle' });
            const edges = await page.evaluate(() => {
                const callout = [...document.querySelectorAll('main .ui-callout')].at(-1);
                const heading = [...document.querySelectorAll('main h2')].find((node) => getComputedStyle(node).textAlign !== 'center');

                return callout ? [callout.getBoundingClientRect().left, heading.closest('section').querySelector('h2').getBoundingClientRect().left] : null;
            });

            expect(edges).not.toBeNull();
            expect(Math.abs(edges[0] - edges[1])).toBeLessThanOrEqual(24);
        });
    }

    for (const size of [24, 32]) {
        for (const width of [320, 375]) {
            test(`tarayıcı yazısı ${size}px iken taşma yok: ${width}px`, async ({ page }) => {
                const session = await page.context().newCDPSession(page);
                await session.send('Page.enable');
                await session.send('Page.setFontSizes', { fontSizes: { standard: size, fixed: size } });
                await page.setViewportSize({ width, height: 800 });
                const wide = [];

                for (const url of ['/', '/de/', '/erp/', '/de/erp/', '/fiyatlandirma/', '/de/preise/', '/moduller/', '/iletisim/', '/de/kontakt/', '/support?lang=de', '/giris/']) {
                    const response = await page.goto(url, { waitUntil: 'load' });

                    expect(response.status(), url).toBe(200);
                    if (await overflow(page) > 1) wide.push(url);
                }

                expect(await page.evaluate(() => parseFloat(getComputedStyle(document.documentElement).fontSize))).toBe(size);
                expect(wide).toEqual([]);
            });
        }
    }

    test('yazdırmada uygulama kabuğu basılmaz ve kapalı bölümlerin içeriği görünür', async ({ page }) => {
        const post = await firstPost(page);

        for (const url of [post, '/sikca-sorulan-sorular/', '/_design/components/code-block']) {
            expect((await page.goto(url, { waitUntil: 'networkidle' })).status(), url).toBe(200);
            await page.emulateMedia({ media: 'print' });
            const state = await page.evaluate(() => ({
                chrome: [...document.querySelectorAll('.ui-header, .ui-footer, .ui-tabbar')].filter((node) => node.getClientRects().length > 0).length,
                hidden: [...document.querySelectorAll('main details:not([open])')]
                    .filter((details) => details.querySelector(':scope > :not(summary)')?.getBoundingClientRect().height === 0).length,
            }));

            expect(state, url).toEqual({ chrome: 0, hidden: 0 });
            await page.emulateMedia({ media: 'screen' });
        }
    });
});

test.describe('hizmet çalışanı altında tek istek ve müşteri alanı', () => {
    test.beforeEach(() => resetRateLimits());

    /** Hizmet çalışanı sayfayı denetleyene dek bekler. */
    const controlled = async (page) => {
        await page.goto('/', { waitUntil: 'load' });
        await page.evaluate(() => navigator.serviceWorker.ready);
        await page.reload({ waitUntil: 'load' });
        await expect.poll(() => page.evaluate(() => Boolean(navigator.serviceWorker.controller))).toBe(true);
    };

    const log = () => fs.readFileSync(path.join(RUN_DIR, 'app.log'), 'utf8');

    test('dışlanan adreslere gezinme sunucuya tek istek gönderir', async ({ page }) => {
        await controlled(page);

        for (const url of ['/checkout', '/hesabim/lisanslar/', '/support', '/search/', '/admin/login']) {
            await page.waitForLoadState('networkidle');
            const before = log().length;
            await page.goto(url, { waitUntil: 'networkidle' });
            const hits = () => log().slice(before).split('\n').filter((line) => line.endsWith(`[GET] URI: ${url}`)).length;
            await expect.poll(hits, { message: url }).toBeGreaterThanOrEqual(1);
            expect(hits(), url).toBe(1);
        }
    });

    test('reddedilen ödeme formunda hata özeti ve eski girdi korunur', async ({ page }) => {
        artisan(['e2e:sell-plan']);
        await controlled(page);
        await page.goto('/checkout?lang=de', { waitUntil: 'networkidle' });
        await page.locator('#checkout-name').fill('Erika Musterfrau');
        await page.locator('button[data-checkout-place]').click();

        await expect(page.locator('a[href="#checkout-email"]')).toBeVisible();
        await expect(page.locator('#checkout-name')).toHaveValue('Erika Musterfrau');
    });

    test('profil kaydında başarı uyarısı ilk gezinmede görünür', async ({ page }) => {
        await controlled(page);
        await openCustomerPage(page, 'profile');
        await page.locator('#billing_name').fill('Örnek Müşteri');
        await page.locator('#country_code').selectOption('TR');
        await page.locator('#address').fill('Örnek Sokak 1');
        await page.locator('#invoice_email').fill('fatura@example.test');
        // Sayfada çıkış formları da vardır; gönderilen, fatura bilgileri formudur.
        await page.locator('form[data-account-form]:has(#billing_name) button[type="submit"]').click();

        await expect(page.getByText(t('site_customer_area.flash.profile_saved', 'tr'))).toBeVisible();
    });

    test('fatura indirme bağlantısının erişilebilir adı görünen etiketle başlar', async ({ page }) => {
        await openCustomerPage(page, 'invoices');
        await expect(page.getByRole('link', { name: new RegExp(`^${t('site_customer_area.invoices.download', 'tr')}`) }).first()).toBeVisible();
        const result = await new AxeBuilder({ page }).withRules(['label-content-name-mismatch']).analyze();

        expect(result.violations).toEqual([]);
    });

    for (const [kind, status] of [['network', 0], ['expired', 419], ['throttled', 429], ['server', 500]]) {
        test(`talep yanıtı: ${kind} satır içi uyarı verir ve metin korunur`, async ({ page }) => {
            const dialogs = [];
            page.on('dialog', (dialog) => {
                dialogs.push(dialog.message());
                dialog.dismiss();
            });
            await page.goto(artisan(['e2e:ticket-link']).trim(), { waitUntil: 'networkidle' });
            await page.route('**/livewire-*/update', (route) => (status === 0 ? route.abort() : route.fulfill({ status, body: '' })));
            const field = page.locator('#support-reply-body');
            const root = page.locator('[wire\\:id]').filter({ has: field });
            await field.fill('Ek bilgi iletiyorum.');
            await root.locator('button[type="submit"]').click();

            await expect(root.locator(`[data-request-message="${kind}"]`)).toBeVisible();
            await expect(root.locator('button[type="submit"]')).toBeEnabled();
            await expect(field).toHaveValue('Ek bilgi iletiyorum.');
            expect(dialogs).toEqual([]);
        });
    }

    test('ön getirme kuralları açıkken yazılır ve CSP ihlali üretmez, kapalıyken yazılmaz', async ({ page }) => {
        const previous = artisan(['e2e:speculation', 'moderate']).trim();
        const violations = [];
        page.on('console', (message) => /Content Security Policy/i.test(message.text()) && violations.push(message.text()));

        try {
            const errors = watchErrors(page);
            await page.goto('/', { waitUntil: 'networkidle' });
            await expect(page.locator('script[type="speculationrules"]')).toHaveCount(1);
            await page.locator('.ui-header-brand').hover();
            expect(violations).toEqual([]);
            errors.assertClean();

            artisan(['e2e:speculation', 'off']);
            await page.goto('/', { waitUntil: 'networkidle' });
            await expect(page.locator('script[type="speculationrules"]')).toHaveCount(0);
        } finally {
            artisan(['e2e:speculation', previous]);
        }
    });
});
