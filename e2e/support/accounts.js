// Müşteri hesabı yardımcıları: hesap test veritabanında kurulur, oturum herkese açık giriş ekranından açılır.
import { artisan } from './artisan.js';
import { resetRateLimits } from './auth.js';

/** Hesap fabrikasının parolası (yalnız test veritabanındaki örnek hesaplar). */
export const CUSTOMER_PASSWORD = 'Parola-Ornek-2026';

/** Giriş formunu doldurup gönderir (betiksiz de çalışır). */
export async function signIn(page, email, password = CUSTOMER_PASSWORD, path = '/giris/') {
  await page.goto(path);
  await page.locator('#email').fill(email);
  await page.locator('#password').fill(password);
  await page.locator('form:has(#password) button[type="submit"]').click();
}

/** Müşteri alanı sayfası => ana dildeki adres parçası (`config/accounts.php` `area_pages`). */
export const AREA_PAGES = { profile: 'profil', invoices: 'faturalar', licenses: 'lisanslar', subscription: 'abonelik', history: 'gecmis' };

/**
 * Yeni (ya da satın alması olan) bir müşteriyle oturum açıp müşteri alanındaki sayfaya gider.
 *
 * @param {import('@playwright/test').Page} page
 * @param {'profile' | 'invoices'} kind  `e2e:<kind>-account` komutu yalnız bu iki tür için tanımlıdır
 */
export async function openCustomerPage(page, kind) {
  const email = artisan([`e2e:${kind}-account`]).trim();
  resetRateLimits();
  await page.context().clearCookies();
  await signIn(page, email);
  await page.waitForURL(/\/hesabim\//);
  await page.goto(`/hesabim/${AREA_PAGES[kind]}/`, { waitUntil: 'networkidle' });

  return email;
}
