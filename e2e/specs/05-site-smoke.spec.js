// Genel site duman testleri: tasarım sistemi stil rehberi, SEO/GEO uçları, JS'siz SSR ve hata sayfası.
import { expect, test, watchErrors } from '../support/fixtures.js';

test.describe('tasarım sistemi stil rehberi', () => {
  test('/_design açılır, konsol hatası yok, yatay taşma yok', async ({ page }) => {
    const errors = watchErrors(page);
    expect((await page.goto('/_design', { waitUntil: 'networkidle' }))?.status()).toBe(200);
    await expect(page.locator('h1').first()).toBeVisible();
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(1);
    errors.assertClean();
  });
});

test.describe('ana sayfa', () => {
  test('sunucuda çizilir: tek H1, kanonik, dil nitelikleri; konsol hatası yok', async ({ page }) => {
    const errors = watchErrors(page);
    const response = await page.goto('/', { waitUntil: 'networkidle' });
    expect(response?.status()).toBe(200);
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(page.locator('html')).toHaveAttribute('lang', /^[a-z]{2}/);
    await expect(page.locator('link[rel=canonical]')).toHaveCount(1);
    errors.assertClean();
  });

  test('JavaScript kapalıyken içerik ve gezinme bağlantıları yine görünür', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, javaScriptEnabled: false });
    const page = await context.newPage();
    expect((await page.goto('/'))?.status()).toBe(200);
    await expect(page.locator('h1')).toHaveCount(1);
    expect(await page.locator('header a[href], nav a[href]').count()).toBeGreaterThan(0);
    await context.close();
  });

  test('mobil görünümde yatay taşma yok @mobile', async ({ page }) => {
    await page.goto('/', { waitUntil: 'networkidle' });
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(1);
  });
});

test.describe('alt sekme çubuğu', () => {
  // Sekme etiketi asla kesilmez (üç nokta yok): her dilde, dar ve orta telefon genişliğinde sığar ya da satıra sarılır.
  for (const path of ['/', '/en/', '/de/', '/fr/', '/nl/']) {
    for (const width of [320, 390]) {
      test(`etiketler kesilmez: ${path} @ ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 800 });
        await page.goto(path, { waitUntil: 'networkidle' });
        // Olumsuz iddia boş kümeyle de geçeceğinden sekme çubuğunun gerçekten çizildiği önce doğrulanır.
        expect(await page.locator('.ui-tabbar-label').count(), 'sekme etiketleri çizilmeli').toBeGreaterThan(0);
        const clipped = await page.$$eval('.ui-tabbar-label', (labels) =>
          labels.filter((label) => label.scrollWidth > label.clientWidth).map((label) => label.textContent.trim()));
        expect(clipped).toEqual([]);
      });
    }
  }
});

// WebKit ve Firefox'ta da koşan (@cross) yerleşim denetimleri: motor farkı taşma ya da ölü menü üretmez.
const overflowOf = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

test.describe('motorlar arası duman @cross', () => {
  for (const width of [360, 640, 1024, 1440]) {
    test(`sistem sayfalarında yatay taşma yok @ ${width}px @cross`, async ({ page }) => {
      await page.setViewportSize({ width, height: 800 });
      await page.goto('/', { waitUntil: 'networkidle' });
      // Fiyatlandırma adresi menüden okunur; adres panel verisidir.
      const pricing = await page.locator('a[href*="fiyat"]').first().getAttribute('href');
      for (const path of ['/', '/de/', pricing, '/_design/components', '/_design/data']) {
        expect((await page.goto(path, { waitUntil: 'load' }))?.status(), path).toBe(200);
        expect(await overflowOf(page), path).toBeLessThanOrEqual(1);
      }
    });
  }

  test('mobil menü açılır, bağlantıları tıklanabilir ve onay/kurulum kartları örtmez @cross', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 760 });
    await page.goto('/', { waitUntil: 'networkidle' });
    await page.locator('.ui-header .ui-mobile-menu > summary').click();
    await expect(page.locator('.ui-header .ui-mobile-menu-panel a').filter({ visible: true }).first()).toBeVisible();
    await expect(page.locator('.ui-consent:not([data-preview])').filter({ visible: true })).toHaveCount(0);
    await expect(page.locator('.ui-install').filter({ visible: true })).toHaveCount(0);
  });

  test('kısa yatay görünümde yüzen panel ekranda kalır @cross', async ({ page }) => {
    await page.setViewportSize({ width: 640, height: 320 });
    await page.goto('/_design/overlays', { waitUntil: 'networkidle' });
    const trigger = page.locator('#popover [popovertarget]').first();
    await trigger.evaluate((node) => node.scrollIntoView({ block: 'center' }));
    await trigger.click();
    const panel = page.locator('.ui-floating:popover-open').first();
    await expect(panel).toBeVisible();
    const box = await panel.boundingBox();
    expect(box.y).toBeGreaterThanOrEqual(-1);
    expect(box.y + box.height).toBeLessThanOrEqual(321);
  });

  test('JavaScript kapalıyken kapalı ipuçları sayfayı genişletmez @cross', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, javaScriptEnabled: false, viewport: { width: 390, height: 800 } });
    const page = await context.newPage();
    expect((await page.goto('/_design/overlays'))?.status()).toBe(200);
    expect(await overflowOf(page)).toBeLessThanOrEqual(1);
    await context.close();
  });

  test('yazdırmada uygulama kabuğu basılmaz @cross', async ({ page }) => {
    await page.goto('/_design/data', { waitUntil: 'networkidle' });
    await page.emulateMedia({ media: 'print' });
    await expect(page.locator('.ui-header, .ui-footer, .ui-code-copy').filter({ visible: true })).toHaveCount(0);
  });
});

test.describe('SEO ve GEO uçları', () => {
  test('robots.txt site haritasını bildirir', async ({ request }) => {
    const response = await request.get('/robots.txt');
    expect(response.status()).toBe(200);
    expect(await response.text()).toMatch(/^Sitemap:\s*https?:\/\//im);
  });

  test('sitemap.xml geçerli bir XML dizinidir', async ({ request }) => {
    const response = await request.get('/sitemap.xml');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type']).toMatch(/xml/);
    expect(await response.text()).toMatch(/<(urlset|sitemapindex)[\s>]/);
  });

  test('llms.txt düz metin olarak sunulur', async ({ request }) => {
    const response = await request.get('/llms.txt');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type']).toMatch(/text\/plain/);
  });

  test('ana sayfanın .md ikizi sunulur', async ({ request }) => {
    const response = await request.get('/index.md');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type']).toMatch(/markdown/);
    expect(await response.text()).toMatch(/^#\s/m);
  });
});

test.describe('hata sayfası', () => {
  test('olmayan adres 404 döner ve noindex taşır', async ({ page }) => {
    const response = await page.goto('/bu-adres-yok-e2e', { waitUntil: 'networkidle' });
    expect(response?.status()).toBe(404);
    await expect(page.locator('h1').first()).toBeVisible();
    await expect(page.locator('meta[name=robots]')).toHaveAttribute('content', /noindex/);
  });
});
