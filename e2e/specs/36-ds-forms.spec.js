// Tasarım sistemi form davranışları: seçim denetimi dokunma hedefleri, hata özeti odağı, ödeme özetinin hata durumu, yavaş istekte
// meşgul düğme, dile uygun dosya yükleme, uzun sözcükte taşmama ve araç satırı yükseklikleri.
import { expect, test, watchErrors } from '../support/fixtures.js';
import { artisan } from '../support/artisan.js';

/** Sayfada yatay taşma (piksel). */
const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

/** Seçim bölümündeki her görünür kutunun dört köşesine dokunur; yalnız o denetimin değiştiğini doğrular. */
async function pressCorners(page, press) {
    const states = () => page.$$eval('#selection input', (inputs) => inputs.map((input) => input.checked));
    const count = await page.locator('#selection input').count();

    for (let index = 0; index < count; index += 1) {
        const input = page.locator('#selection input').nth(index);
        const radio = (await input.getAttribute('type')) === 'radio';
        await input.scrollIntoViewIfNeeded();

        for (const [dx, dy] of [[1, 1], [-1, 1], [1, -1], [-1, -1]]) {
            const box = await input.boundingBox();
            const before = await states();
            await press(dx > 0 ? box.x + 1.5 : box.x + box.width - 1.5, dy > 0 ? box.y + 1.5 : box.y + box.height - 1.5);
            const after = await states();
            const changed = after.map((value, at) => (value === before[at] ? null : at)).filter((at) => at !== null);

            if (radio) {
                // Radyo: tıklanan seçili olur; aynı grupta en çok eski seçim kalkar.
                expect(after[index], `radyo ${index}`).toBe(true);
                expect(changed.filter((at) => at !== index).every((at) => before[at] === true), `radyo ${index}`).toBe(true);
            } else {
                expect(changed, `denetim ${index}`).toEqual([index]);
            }
        }
    }
}

test.describe('seçim denetimleri', () => {
    test('fareyle her köşe yalnız kendi kutusunu değiştirir', async ({ page }) => {
        await page.goto('/_design/primitives', { waitUntil: 'networkidle' });
        await pressCorners(page, (x, y) => page.mouse.click(x, y));
    });

    test('dokunmatikte her köşe yalnız kendi kutusunu değiştirir ve satır hedefi en az 44px', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL, viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
        const page = await context.newPage();
        await page.goto('/_design/primitives', { waitUntil: 'networkidle' });
        const heights = await page.$$eval('#selection .ui-choice', (rows) => rows.map((row) => row.getBoundingClientRect().height));
        expect(Math.min(...heights)).toBeGreaterThanOrEqual(44);
        await pressCorners(page, (x, y) => page.touchscreen.tap(x, y));
        await context.close();
    });
});

test.describe('uzun metin ve araç satırı', () => {
    test('320px genişlikte uzun sözcüklü rozet, çip, boş durum ve alan taşmaz', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 800 });
        await page.goto('/_design/primitives', { waitUntil: 'networkidle' });
        const clipped = await page.evaluate(() => {
            const word = 'Datenschutzgrundverordnungskonformitaetsbescheinigungsantragsformular';
            const targets = ['#badges .ui-badge', '#chips .ui-chip', '#states .ui-empty-title', '#states .ui-empty-actions .ui-button', '#fields .ui-label', '#selection .ui-choice-label'];
            const found = targets.map((selector) => document.querySelector(selector));
            found.forEach((element) => {
                const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT, { acceptNode: (node) => (node.textContent.trim() ? 1 : 3) });
                walker.nextNode().textContent = word;
            });

            return found.map((element, at) => ({ selector: targets[at], right: element.getBoundingClientRect().right, hidden: element.scrollWidth - element.clientWidth }))
                .filter((row) => row.right > document.documentElement.clientWidth + 1 || row.hidden > 1);
        });
        expect(clipped).toEqual([]);
        expect(await overflow(page)).toBeLessThanOrEqual(1);
    });

    test('girdi grupları basamak yüksekliğine tam oturur', async ({ page }) => {
        await page.goto('/_design/primitives', { waitUntil: 'networkidle' });
        const rows = await page.$$eval('#groups .ui-input-group', (groups) => groups.map((group) => ({
            size: group.dataset.size,
            group: group.getBoundingClientRect().height,
            input: group.querySelector('input').getBoundingClientRect().height,
        })));
        for (const row of rows) {
            const expected = { sm: 28, md: 32, lg: 36 }[row.size];
            expect(row.group, row.size).toBe(expected);
            expect(row.input, row.size).toBe(expected);
        }
    });
});

test.describe('destek formu', () => {
    test('boş gönderimde odak hata özetine gelir, başlık ön ek alır ve bağlantı alanı odaklar', async ({ page }) => {
        const errors = watchErrors(page);
        await page.goto('/support?lang=de', { waitUntil: 'networkidle' });
        const form = page.locator('form').filter({ has: page.locator('#support-name') });
        const title = await page.title();

        await form.locator('button[type=submit]').click();

        const summary = form.locator('.ui-error-summary');
        await expect(summary).toBeFocused();
        await expect(page).toHaveTitle(`Fehler: ${title}`);

        const links = summary.locator('a');
        expect(await links.count()).toBeGreaterThanOrEqual(5);
        for (let index = 0; index < (await links.count()); index += 1) {
            const id = (await links.nth(index).getAttribute('href')).slice(1);
            await links.nth(index).click();
            expect(await page.evaluate((target) => document.activeElement?.id === target || document.getElementById(target)?.contains(document.activeElement), id), id).toBe(true);
        }
        errors.assertClean();
    });

    test('dosya yükleme dile uygun tetikleyici, ilerleme ve benzersiz kaldırma adı verir', async ({ page }) => {
        const errors = watchErrors(page);
        await page.goto('/support?lang=de', { waitUntil: 'networkidle' });
        const upload = page.locator('.ui-file-upload').first();
        await expect(upload).toHaveAttribute('data-enhanced', 'true');
        await expect(upload.locator('.ui-file-upload-trigger')).toHaveText(/Dateien auswählen/);
        expect((await upload.locator('input[type=file]').boundingBox()).width).toBeLessThanOrEqual(1);

        const file = { name: 'protokoll.txt', mimeType: 'text/plain', buffer: Buffer.from('log') };
        await upload.locator('input[type=file]').setInputFiles([file, file]);
        await expect(upload.locator('.ui-attachment')).toHaveCount(2);
        await expect(upload.locator('.ui-file-upload-status')).toHaveText('Die Dateien wurden hochgeladen.');

        const names = await upload.locator('.ui-attachment button').evaluateAll((buttons) => buttons.map((button) => button.getAttribute('aria-label')));
        expect(new Set(names).size).toBe(2);
        await upload.locator('.ui-attachment button').first().click();
        await expect(upload.locator('.ui-attachment')).toHaveCount(1);
        errors.assertClean();
    });

    test('yavaş istekte düğme meşgul görünür ve genişliği değişmez', async ({ page }) => {
        await page.goto('/support?lang=tr', { waitUntil: 'networkidle' });
        const button = page.locator('form').filter({ has: page.locator('#support-name') }).locator('button[type=submit]');
        const width = (await button.boundingBox()).width;
        await page.route(/\/livewire[^/]*\/update/, async (route) => {
            await new Promise((resolve) => setTimeout(resolve, 1500));
            await route.continue();
        });

        await button.click();

        await expect(button).toHaveAttribute('aria-busy', 'true');
        await expect(button).toBeDisabled();
        expect((await button.boundingBox()).width).toBe(width);
        await expect(button).not.toHaveAttribute('aria-busy', 'true');
    });
});

test.describe('ödeme özeti hata durumu', () => {
    let plan;

    test.beforeAll(() => {
        plan = artisan(['e2e:sell-plan']).trim();
    });

    const failures = {
        '419': (route) => route.fulfill({ status: 419, body: '' }),
        '429': (route) => route.fulfill({ status: 429, body: '' }),
        '500': (route) => route.fulfill({ status: 500, body: '' }),
        çevrimdışı: (route) => route.abort('internetdisconnected'),
    };

    for (const [name, respond] of Object.entries(failures)) {
        test(`${name}: uyarı açılır, tutar güncel değil olur, sipariş gönderilmez`, async ({ page }) => {
            await page.goto(`/checkout?plan=${plan}&lang=tr`, { waitUntil: 'networkidle' });
            const notice = page.locator('[data-checkout-stale-body]');
            const manual = page.locator('[data-checkout-manual]');
            await expect(notice).toBeHidden();
            await expect(manual).toBeHidden();

            let fail = true;
            const placed = [];
            page.on('request', (request) => {
                if (request.method() === 'POST' && request.isNavigationRequest()) placed.push(request.url());
            });
            await page.route(/\/checkout\/summary/, (route) => (fail ? respond(route) : route.continue()));

            await page.locator('#checkout-country').selectOption('DE');

            await expect(notice).toBeVisible();
            await expect(manual).toBeVisible();
            await expect(page.locator('[data-checkout-part="summary"]')).toHaveAttribute('data-stale', '');

            // Yerel alan doğrulaması devre dışı: engelin güncel olmayan tutardan geldiği sınanır.
            await page.locator('#checkout-form').evaluate((form) => { form.noValidate = true; });
            const place = page.locator('[data-checkout-place]');
            await expect(place).toBeEnabled();
            await place.click();
            await expect(page.locator('[data-checkout-stale]')).toBeFocused();
            expect(placed).toEqual([]);

            fail = false;
            if (name === '419') {
                // Oturum süresi dolmuş: yeniden deneme sayfayı yeniler.
                await Promise.all([page.waitForEvent('load'), page.locator('[data-checkout-retry]').click()]);
            } else {
                await page.locator('[data-checkout-retry]').click();
            }

            await expect(notice).toBeHidden();
            await expect(manual).toBeHidden();
            expect(await overflow(page)).toBeLessThanOrEqual(1);
        });
    }
});

test.describe('kabuk ve yerleşim', () => {
    test('iletişim sayfasında geniş ekranda iletişim kartı yan sütundadır; dar ekranlarda taşma yok', async ({ page }) => {
        for (const width of [1920, 1280, 360, 320]) {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('/iletisim/', { waitUntil: 'networkidle' });
            expect(await overflow(page), String(width)).toBeLessThanOrEqual(1);

            const aside = page.locator('.ui-contact-layout .ui-split-aside');
            if (width >= 1280) {
                // Yan sütun yoksa (iletişim bilgisi boş ya da şablon bozuk) test sessizce geçmesin.
                await expect(aside).toHaveCount(1);
                const main = await page.locator('.ui-contact-layout .ui-split-main').boundingBox();
                // Dengeli yerleşim: bilgi kartı solda, form sağda; ikisi yan yana durur (alta inmez).
                const side = await aside.boundingBox();
                expect(side.x + side.width).toBeLessThanOrEqual(main.x + 1);
            }
        }
    });
});
