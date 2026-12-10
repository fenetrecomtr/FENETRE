// Tekrarlanan panel akışları: müşteri ve lisans oluşturma, anahtarı gösterme.
import { expect } from '@playwright/test';
import { field, pickOption } from './filament.js';
import { loadRun } from './env.js';
import { t } from './lang.js';

// Düğme metinleri `lang/` dosyalarından (Filament dahil) çözülür; "Oluştur" ile "Oluştur ve Yeni Oluştur" karışmasın diye tam eşleşme aranır.
const button = (scope, name) => scope.getByRole('button', { name, exact: true });
const nextLabel = () => t('filament-schemas::components.wizard.actions.next_step.label');
const createLabel = () => t('filament-panels::resources/pages/create-record.form.actions.create.label');

/** Müşteri sihirbazını doldurup kaydı oluşturur; müşteri görüntüleme adresini döndürür. */
export async function createCustomer(page, name, email) {
  await page.goto('/admin/customers/create', { waitUntil: 'networkidle' });
  await field(page, t('customers.fields.name')).locator('input').fill(name);
  await button(page, nextLabel()).click();
  await field(page, t('customers.fields.email')).locator('input').fill(email);
  await button(page, nextLabel()).click();
  await button(page, createLabel()).first().click();
  await page.waitForURL(/\/admin\/customers\/(?!create)[^/]+$/);
  return page.url();
}

/** Lisans formunu doldurup oluşturur; lisans görüntüleme adresini döndürür. */
export async function createLicense(page, customerName, planName) {
  await page.goto('/admin/licensing/licenses/create', { waitUntil: 'networkidle' });
  await pickOption(page, t('license_panel.fields.customer'), customerName);
  await pickOption(page, t('license_panel.fields.plan'), planName);
  await button(page, createLabel()).first().click();
  await page.waitForURL(/\/admin\/licensing\/licenses\/(?!create)[^/]+$/);
  return page.url();
}

/** "Anahtarı Göster" eylemi: parola doğrulamasıyla (sudo) anahtarı okur. */
export async function revealLicenseKey(page) {
  await page.waitForLoadState('networkidle');
  await button(page, t('license_panel.actions.reveal.label')).first().click();
  const modal = page.locator('.fi-modal-window:visible').first();
  await button(modal, t('license_panel.actions.reveal.submit')).waitFor();
  await fillSudoPassword(modal);
  await button(modal, t('license_panel.actions.reveal.submit')).click();
  const pattern = /[A-Z0-9]{5}(?:-[A-Z0-9]{5}){4}/;
  const key = modal.getByText(pattern);
  await expect(key.first()).toBeVisible();
  const value = (await key.first().innerText()).match(pattern)[0];
  await button(modal, t('license_panel.actions.close')).click();
  return value;
}

/** "Diğer İşlemler" menüsünden bir eylemi açar. */
export async function openMoreAction(page, label) {
  await page.waitForLoadState('networkidle');
  await button(page, t('license_panel.actions.more')).first().click();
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
  await button(modal, t('security.sudo.confirm')).click();
}
