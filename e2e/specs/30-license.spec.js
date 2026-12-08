// Akış 2: lisans oluştur -> API ile aktive et -> pasifleştir (askıya al).
import { expect, test, watchErrors } from '../support/fixtures.js';
import { createCustomer, createLicense, fillSudoPassword, openMoreAction, revealLicenseKey } from '../support/flows.js';
import { licenseCall, verifySigned, keyHash } from '../support/license.js';

test('lisans yaşam döngüsü: oluştur, API ile etkinleştir, askıya al', async ({ asRole, request }) => {
  const page = await asRole('owner');
  const errors = watchErrors(page);
  const stamp = Date.now().toString(36);
  const customer = `E2E Lisans ${stamp}`;
  const domain = `erp-${stamp}.example.test`;

  await createCustomer(page, customer, `lisans-${stamp}@example.test`);
  await createLicense(page, customer, 'Başlangıç');
  await expect(page.locator(".fi-badge", { hasText: /etk.n/i }).first()).toBeVisible();

  const key = await revealLicenseKey(page);

  // Etkinleştirme: imzalı cevap, alan adı bağı ve anahtar özeti.
  const activated = await licenseCall(request, 'activate', { key, domain });
  expect(activated.status()).toBe(200);
  const { valid, payload } = verifySigned(await activated.json());
  expect(valid).toBe(true);
  expect(payload).toMatchObject({ action: 'activate', status: 'active', domain, key_hash: keyHash(key) });

  // Aynı anahtar ikinci bir alan adına (azami bağ 1) bağlanamaz.
  const second = await licenseCall(request, 'activate', { key, domain: `baska-${stamp}.example.test` });
  const refused = second.status() >= 400 ? null : verifySigned(await second.json()).payload;
  if (refused) expect(refused.status).not.toBe('active');

  // Panelde alan adı bağı görünür.
  await page.reload({ waitUntil: 'networkidle' });
  await expect(page.getByText(domain).first()).toBeVisible();

  // Askıya alma: sonraki denetim etkin dönmez.
  await openMoreAction(page, 'Askıya Al');
  const modal = page.locator('.fi-modal-window:visible').first();
  await modal.locator('textarea').fill('E2E askıya alma');
  await fillSudoPassword(modal);
  await modal.locator('button[type=submit]').click();
  await expect(page.locator(".fi-badge", { hasText: /ask.da/i }).first()).toBeVisible();

  const checked = await licenseCall(request, 'check', { key, domain });
  const answer = await checked.json();
  if (answer.payload) expect(verifySigned(answer).payload.status).not.toBe('active');
  else expect(checked.status()).toBeGreaterThanOrEqual(400);

  errors.assertClean();
});
