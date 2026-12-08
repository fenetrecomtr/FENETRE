// Tekrarlanan panel akışları: müşteri ve lisans oluşturma, anahtarı gösterme.
import { expect } from '@playwright/test';
import { field, pickOption } from './filament.js';
import { loadRun } from './env.js';

/** Müşteri sihirbazını doldurup kaydı oluşturur; müşteri görüntüleme adresini döndürür. */
export async function createCustomer(page, name, email) {
  await page.goto('/admin/customers/create', { waitUntil: 'networkidle' });
  await field(page, 'Ad / Görünen Ad').locator('input').fill(name);
  await page.locator('button:has-text("İleri")').click();
  await field(page, 'E-posta').locator('input').fill(email);
  await page.locator('button:has-text("İleri")').click();
  await page.locator('button:has-text("Oluştur")').first().click();
  await page.waitForURL(/\/admin\/customers\/[0-9A-Z]{26}$/);
  return page.url();
}

/** Lisans formunu doldurup oluşturur; lisans görüntüleme adresini döndürür. */
export async function createLicense(page, customerName, planName) {
  await page.goto('/admin/licensing/licenses/create', { waitUntil: 'networkidle' });
  await pickOption(page, 'Müşteri', customerName);
  await pickOption(page, 'Plan', planName);
  await page.locator('button:has-text("Oluştur")').first().click();
  await page.waitForURL(/\/admin\/licensing\/licenses\/[0-9A-Z]{26}$/);
  return page.url();
}

/** "Anahtarı Göster" eylemi: parola doğrulamasıyla (sudo) anahtarı okur. */
export async function revealLicenseKey(page) {
  await page.waitForLoadState('networkidle');
  await page.locator('button:has-text("Anahtarı Göster")').first().click();
  const modal = page.locator('.fi-modal-window:visible').first();
  await modal.locator('button:has-text("Göster")').waitFor();
  await fillSudoPassword(modal);
  await modal.locator('button:has-text("Göster")').click();
  const pattern = /[A-Z0-9]{5}(?:-[A-Z0-9]{5}){4}/;
  const key = modal.getByText(pattern);
  await expect(key.first()).toBeVisible();
  const value = (await key.first().innerText()).match(pattern)[0];
  await modal.locator('button:has-text("Kapat")').click();
  return value;
}

/** "Diğer İşlemler" menüsünden bir eylemi açar. */
export async function openMoreAction(page, label) {
  await page.waitForLoadState('networkidle');
  await page.locator('button:has-text("Diğer İşlemler")').first().click();
  await page.locator('.fi-dropdown-panel:visible').getByText(label, { exact: true }).click();
}

/** Hassas işlem penceresi: sudo süresi dolmuşsa parola alanı görünür ve doldurulur; açık pencerede alan yoktur. */
export async function fillSudoPassword(modal) {
  const password = modal.locator('input[type=password]');
  if ((await password.count()) > 0) await password.fill(loadRun().password);
}

/**
 * Hassas işlemlerde panel "Parolanızı Doğrulayın" penceresi açar (sudo); açılırsa parola girilip doğrulanır.
 * Pencere açılmazsa (sudo süresi içinde) hiçbir şey yapılmaz.
 */
export async function confirmPasswordIfAsked(page) {
  const modal = page.locator('.fi-modal-window:visible', { has: page.locator('input[type=password]') }).first();
  const asked = await modal.waitFor({ state: 'visible', timeout: 2500 }).then(() => true, () => false);
  if (!asked) return;
  await modal.locator('input[type=password]').fill(loadRun().password);
  await modal.locator('button:has-text("Doğrula")').click();
}
