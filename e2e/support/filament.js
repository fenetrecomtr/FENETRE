// Filament form/table yardımcıları: seçim alanları, bildirimler ve tablo arama.
import { expect } from '@playwright/test';

/** Etiketine göre alan sarmalayıcısı. */
export const field = (page, label) => page.locator('.fi-fo-field', { has: page.locator('label', { hasText: label }) }).first();

/** Seçim (select) alanında seçeneği metnine göre seçer; aranabilir alanlarda önce arama kutusuna yazar. */
export async function pickOption(page, label, optionText) {
  const wrapper = field(page, label);
  await wrapper.locator('button').first().click();
  const search = page.locator('.fi-select-input-search-ctn input, input[type=search]:visible').first();
  if (await search.isVisible().catch(() => false)) await search.fill(optionText);
  const option = page.locator('[role=option]', { hasText: optionText }).first();
  await option.waitFor({ state: 'visible' });
  await option.click();
}

/** Filament bildirimi (toast) görünür olana dek bekler ve metnini döndürür. */
export async function expectNotification(page, text) {
  const toast = page.locator('.fi-no-notification', { hasText: text }).first();
  await expect(toast).toBeVisible();
  return toast;
}

/** Liste tablosunda arama kutusuna yazar ve sonucu bekler. */
export async function searchTable(page, term) {
  const input = page.locator('.fi-ta-search-field input').first();
  await input.fill(term);
  await page.waitForLoadState('networkidle');
}

/** Livewire isteklerinin bitmesini bekler (ağ boşta). */
export const settle = (page) => page.waitForLoadState('networkidle');
