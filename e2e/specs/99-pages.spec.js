// Sayfa başına erişilebilirlik (axe: kritik/ciddi ihlal 0) ve tr + en panel giriş ekranı anlık görüntüleri.
import { expect, test, watchErrors } from '../support/fixtures.js';
import { KNOWN_PANEL_FINDINGS, expectAccessible } from '../support/a11y.js';

/** Oturumsuz erişilen sayfalar. */
const PUBLIC_PAGES = ['/admin/login'];

/** Panel sayfaları (owner oturumuyla). */
const PANEL_PAGES = [
  '/admin', '/admin/customers', '/admin/plans', '/admin/licensing/licenses', '/admin/billing/orders', '/admin/billing/payments',
  '/admin/support/tickets', '/admin/monitors', '/admin/monitoring-live', '/admin/incidents', '/admin/system/health', '/admin/system/backups', '/admin/cms/pages',
  '/admin/cms/home-page', '/admin/profile',
];

test.describe('erişilebilirlik: oturumsuz sayfalar', () => {
  for (const path of PUBLIC_PAGES) {
    test(`${path}`, async ({ page }) => {
      const errors = watchErrors(page);
      expect((await page.goto(path, { waitUntil: 'networkidle' }))?.status()).toBe(200);
      await expectAccessible(page, { tolerate: KNOWN_PANEL_FINDINGS, panelTheme: true });
      errors.assertClean();
    });
  }
});

test.describe('erişilebilirlik: panel sayfaları', () => {
  for (const path of PANEL_PAGES) {
    test(`${path}`, async ({ asRole }) => {
      const page = await asRole('owner');
      const errors = watchErrors(page);
      expect((await page.goto(path, { waitUntil: 'networkidle' }))?.status()).toBe(200);
      await expectAccessible(page, { tolerate: KNOWN_PANEL_FINDINGS, panelTheme: true });
      errors.assertClean();
    });
  }
});

test.describe('görsel anlık görüntüler (tr + en)', () => {
  for (const [lang, locale] of [['tr', 'tr-TR'], ['en', 'en-US']]) {
    test.describe(lang, () => {
      test.use({ locale });

      test('giriş ekranı', async ({ page }) => {
        await page.goto('/admin/login', { waitUntil: 'networkidle' });
        await expect(page).toHaveScreenshot(`login-${lang}.png`);
      });
    });
  }
});
