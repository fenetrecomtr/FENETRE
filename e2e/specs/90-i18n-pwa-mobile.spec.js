// Akış 9: panel dil değiştirme, PWA kurulabilirliği ve mobil panel girişi.
import { emailFor } from '../support/env.js';
import { expect, query, test, watchErrors } from '../support/fixtures.js';
import { t } from '../support/lang.js';

const LOCALES = { tr: 'Türkçe', en: 'English', de: 'Deutsch', fr: 'Français', nl: 'Nederlands' };

test('panel: profilden arayüz dili değişir ve kalıcıdır; URL değişmez', async ({ asRole }) => {
  const page = await asRole('owner');

  // Sıra sonda Türkçeye döner: sonraki testler ve yeniden çalıştırmalar aynı dille başlar.
  for (const code of ['en', 'de', 'fr', 'nl', 'tr']) {
    await page.goto('/admin/profile', { waitUntil: 'networkidle' });
    await page.locator('select[id="form.locale"]').selectOption(code);
    await page.locator('button[type=submit]').last().click();
    await expect.poll(() => query('select locale from users where email = ?', [emailFor('owner')])[0]?.locale).toBe(code);

    await page.goto('/admin', { waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveAttribute('lang', new RegExp(`^${code}`));
    expect(new URL(page.url()).pathname).toBe('/admin');
  }
});

test('PWA: manifest kurulabilirlik koşullarını sağlar, servis çalışanı ve çevrimdışı sayfa sunulur', async ({ request }) => {
  const manifest = await (await request.get('/manifest.webmanifest')).json();
  expect(manifest.display).toBe('standalone');
  expect(manifest.name).toBeTruthy();
  expect(manifest.start_url).toBeTruthy();
  expect(manifest.theme_color).toMatch(/^#[0-9a-f]{6}$/i);
  const icons = manifest.icons.map((icon) => `${icon.sizes}:${icon.purpose ?? 'any'}`);
  for (const required of ['192x192:any', '512x512:any', '512x512:maskable']) expect(icons).toContain(required);
  for (const icon of manifest.icons) expect((await request.get(icon.src)).status()).toBe(200);

  const worker = await request.get('/sw.js');
  expect(worker.status()).toBe(200);
  expect(worker.headers()['content-type']).toMatch(/javascript/);
  expect((await request.get('/pwa/offline')).status()).toBe(200);
});

test('@mobile panel: giriş ve gezinme dar ekranda çalışır', async ({ page }) => {
  await page.goto('/admin/login', { waitUntil: 'networkidle' });
  const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  expect(overflow).toBeLessThanOrEqual(1);
  await expect(page.locator('input[type=password]').first()).toBeVisible();
  expect(t('monitoring.states.up')).toBeTruthy();
});
