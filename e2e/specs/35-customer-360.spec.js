// Akış 3: müşteri 360 görünümü — tüm sekmeler (ilişki yöneticileri) açılır ve ilgili kayıtları gösterir.
import { expect, test, watchErrors } from '../support/fixtures.js';
import { createCustomer, createLicense } from '../support/flows.js';
import { KNOWN_PANEL_FINDINGS, expectAccessible } from '../support/a11y.js';

test('müşteri sayfasındaki tüm sekmeler hatasız açılır ve lisans Lisanslar sekmesinde görünür', async ({ asRole }) => {
  const page = await asRole('owner');
  const stamp = Date.now().toString(36);
  const customer = `E2E 360 ${stamp}`;

  const customerUrl = await createCustomer(page, customer, `360-${stamp}@example.test`);
  await createLicense(page, customer, 'Başlangıç');

  const errors = watchErrors(page);
  await page.goto(customerUrl, { waitUntil: 'networkidle' });
  await expect(page.getByRole('heading', { name: customer }).first()).toBeVisible();

  const tabs = page.locator('[role=tab]');
  const labels = await tabs.allInnerTexts();
  expect(labels.length).toBeGreaterThanOrEqual(8);

  for (const [index, label] of labels.entries()) {
    await tabs.nth(index).click();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('[role=tabpanel]:visible').first(), `Sekme: ${label}`).toBeVisible();
  }

  // Lisans sekmesi bu müşterinin lisansını listeler.
  await page.locator('[role=tab]', { hasText: /Lisanslar/ }).click();
  await page.waitForLoadState('networkidle');
  await expect(page.locator('[role=tabpanel]:visible .fi-ta-row').first()).toBeVisible();

  await expectAccessible(page, { tolerate: KNOWN_PANEL_FINDINGS, panelTheme: true });
  errors.assertClean();
});
