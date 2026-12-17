// İçerik ve çizim sözleşmesi: modül dizini ve profili, sayfa başlığı tutarlılığı, yasal taslaklar, fiyat vergi notu,
// göreli kırıntı bağlantıları ve alt sekme çubuğunda tek etkin öğe.
import { expect, test, watchErrors } from '../support/fixtures.js';
import { artisan } from '../support/artisan.js';

/** Yatay taşma (piksel). */
const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

/** Bir çevirinin dildeki değeri. */
const line = (locale, key) => JSON.parse(artisan(['e2e:lang', locale, key]).trim());

const WIDTHS = [360, 1440];

test.describe('modül dizini ve profili', () => {
    for (const width of WIDTHS) {
        test(`dizin giriş ve kapanış çağrısı taşır, profil tek H1 çizer: ${width}px`, async ({ page }) => {
            const errors = watchErrors(page);
            await page.setViewportSize({ width, height: 900 });
            await page.goto('/moduller/', { waitUntil: 'networkidle' });

            await expect(page.locator('h1')).toHaveCount(1);
            await expect(page.locator('main')).toContainText(line('tr', 'site_catalog.module_grid.cta_title'));
            expect(await overflow(page)).toBeLessThanOrEqual(1);

            await page.goto('/moduller/uretim/', { waitUntil: 'networkidle' });
            await expect(page.locator('h1')).toHaveCount(1);
            const paragraphs = await page.locator('main p').allInnerTexts();
            const long = paragraphs.map((text) => text.trim()).filter((text) => text.length > 40);
            expect(new Set(long).size).toBe(long.length);
            expect(await overflow(page)).toBeLessThanOrEqual(1);
            errors.assertClean();
        });
    }
});

test.describe('sayfa başlığı ve yasal metinler', () => {
    test('hakkımızda, SSS ve yasal sayfalarda başlık bandı aynı zemin ve punto ile çizilir', async ({ page }) => {
        const seen = new Set();

        for (const path of ['/hakkimizda/', '/sikca-sorulan-sorular/', '/gizlilik/', '/kvkk/']) {
            await page.goto(path, { waitUntil: 'networkidle' });
            await expect(page.locator('h1')).toHaveCount(1);
            seen.add(await page.evaluate(() => {
                const heading = document.querySelector('main h1');
                let band = heading;
                while (band.parentElement && !band.classList.contains('ui-page-header')) band = band.parentElement;

                return `${getComputedStyle(band).backgroundColor}|${getComputedStyle(heading).fontSize}`;
            }));
        }

        expect([...seen]).toHaveLength(1);
    });

    test('yasal taslaklar en az dört alt başlık taşır', async ({ page }) => {
        for (const path of ['/gizlilik/', '/kullanim-kosullari/', '/cerez-politikasi/', '/kvkk/', '/en/privacy/']) {
            await page.goto(path, { waitUntil: 'networkidle' });
            expect(await page.locator('main h2').count(), path).toBeGreaterThanOrEqual(4);
        }
    });
});

test.describe('fiyatlandırma ve gezinme', () => {
    test('vergi notu fiyat sayfasında tam bir kez yazılır', async ({ page }) => {
        await page.goto('/fiyatlandirma/', { waitUntil: 'networkidle' });
        const text = await page.locator('main').innerText();
        const note = line('tr', 'site_catalog.tax_note');
        expect(text.split(note).length - 1).toBe(1);
    });

    test('görünür kırıntı bağlantıları görelidir', async ({ page }) => {
        await page.goto('/moduller/uretim/', { waitUntil: 'networkidle' });
        const hrefs = await page.locator('.ui-breadcrumb-link').evaluateAll((links) => links.map((link) => link.getAttribute('href')));
        expect(hrefs.length).toBeGreaterThan(0);
        expect(hrefs.filter((href) => !href.startsWith('/'))).toEqual([]);
    });

    test('alt sekme çubuğunda en çok bir geçerli sayfa bağlantısı vardır @mobile', async ({ page }) => {
        for (const path of ['/', '/moduller/', '/moduller/uretim/', '/fiyatlandirma/', '/blog/']) {
            await page.goto(path, { waitUntil: 'networkidle' });
            expect(await page.locator('.ui-tabbar-list [aria-current="page"]').count(), path).toBeLessThanOrEqual(1);
        }
    });
});
