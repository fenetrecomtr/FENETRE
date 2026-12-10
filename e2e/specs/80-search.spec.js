// Akış 8: Ctrl/Cmd+K arama paleti panelde.
import { expect, test } from '../support/fixtures.js';

const SHORTCUT = process.platform === 'darwin' ? 'Meta+k' : 'Control+k';

test('panel: kısayol paleti açar, kayıtları gruplar halinde bulur, Esc kapatır', async ({ asRole }) => {
  const page = await asRole('owner');
  await page.goto('/admin', { waitUntil: 'networkidle' });

  await page.keyboard.press(SHORTCUT);
  const palette = page.locator('.cmdk');
  await expect(palette).toBeVisible();

  await page.keyboard.type('müşteri');
  await expect(palette.getByText('Gezinme')).toBeVisible();
  await expect(palette.getByText('Müşteriler').first()).toBeVisible();

  // Escape paleti kapatır.
  await page.keyboard.press('Escape');
  await expect(palette).toBeHidden();
});

test('panel: arama rol yetkisine uyar (viewer lisans ve kurulum sonucu dışında kalan yönetim kayıtlarını görmez)', async ({ asRole }) => {
  const page = await asRole('viewer');
  await page.goto('/admin', { waitUntil: 'networkidle' });
  await page.keyboard.press(SHORTCUT);
  // Sonuçlar Livewire gidiş-dönüşüyle gelir: yanıt beklenmeden yazılan olumsuz iddia her zaman geçerdi.
  const searched = page.waitForResponse((response) => response.url().includes('/livewire') && response.request().method() === 'POST');
  await page.keyboard.type('kullanıcı');
  await expect(page.locator('.cmdk')).toBeVisible();
  await searched;
  await expect(page.locator('.cmdk').getByText('e2e-owner@example.test')).toHaveCount(0);
});
