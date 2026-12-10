// Filament form yardımcıları: alan sarmalayıcısı ve seçim alanları.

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
