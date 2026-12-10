// Kabul senaryoları (tarayıcı): klavye kısayolları, komut paleti ve gelişmiş filtre göstergeleri.
// Kimlikler `tests/Acceptance/AcceptanceMatrix.php` içindeki maddelerle eşleşir (K1, K2, F1, M1).
import { expect, test } from '../support/fixtures.js';

const SHORTCUT = process.platform === 'darwin' ? 'Meta+k' : 'Control+k';

test('[K1] panel: Ctrl/Cmd+K komut paletini açar ve Esc kapatır', async ({ asRole }) => {
  const page = await asRole('owner');
  await page.goto('/admin', { waitUntil: 'networkidle' });

  await page.keyboard.press(SHORTCUT);
  await expect(page.locator('.cmdk')).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(page.locator('.cmdk')).toBeHidden();
});

test('[K2] panel: soru işareti kısayol yardım penceresini açar', async ({ asRole }) => {
  const page = await asRole('owner');
  await page.goto('/admin', { waitUntil: 'networkidle' });

  const help = page.locator('[data-shortcuts-help]');
  await expect(help).toBeHidden();
  await page.keyboard.press('Shift+/');
  await expect(help).toBeVisible();
  await expect(help.locator('kbd').first()).toBeVisible();
});

test('[F1] müşteri listesi tablo araç çubuğunu gösterir', async ({ asRole }) => {
  const page = await asRole('owner');
  await page.goto('/admin/customers', { waitUntil: 'networkidle' });

  await expect(page.locator('.fi-ta-header-toolbar')).toBeVisible();
});

test('[M1] canlı izleme panosu beş durum sayacını gösterir', async ({ asRole }) => {
  const page = await asRole('owner');
  await page.goto('/admin/monitoring-live', { waitUntil: 'networkidle' });

  for (const state of ['up', 'degraded', 'down', 'stale', 'flapping']) {
    await expect(page.locator(`[data-live-count="${state}"]`)).toBeVisible();
  }
});
