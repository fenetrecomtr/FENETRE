// Giriş yardımcıları: arayüzden gerçek giriş (MFA dahil) ve rol başına oturum durumu dosyaları.
import fs from 'node:fs';
import path from 'node:path';
import { artisan } from './artisan.js';
import { AUTH_DIR, RUN_DIR, emailFor, loadRun } from './env.js';
import { currentStep, totpCode } from './totp.js';

export const statePath = (role) => path.join(AUTH_DIR, `${role}.json`);

const stepFile = (role) => path.join(RUN_DIR, `totp-${role}.json`);

/**
 * Bu rolün hesabı için kullanılabilir yeni bir TOTP kodu verir; aynı adımın kodu ikinci kez kabul edilmediği için
 * işlemler arası "son kullanılan adım" bir dosyada tutulur ve gerekirse sonraki adım beklenir.
 */
export async function nextTotp(role) {
  const secret = loadRun().totpSecrets[role];
  if (!secret) throw new Error(`"${role}" rolünün MFA sırrı yok.`);
  const used = () => (fs.existsSync(stepFile(role)) ? Number(fs.readFileSync(stepFile(role), 'utf8')) : 0);
  while (currentStep() <= used()) await new Promise((resolve) => setTimeout(resolve, 1000));
  const step = currentStep();
  fs.writeFileSync(stepFile(role), String(step));
  return totpCode(secret, step);
}

/**
 * Hız sınırı sayaçları (panel girişi dakikada 5 deneme / IP; genel `throttle:N,M` uçları IP başına ortak sayaç)
 * önbellekte tutulur. Tüm testler tek IP'den geldiği için, sayaca dayanan testlerden önce sayaç sıfırlanır
 * (test veritabanındaki önbellek tablosu temizlenir).
 */
export function resetRateLimits() {
  artisan(['cache:clear']);
}

/** Giriş formunu doldurur ve gönderir (MFA adımına girmez). */
export async function submitCredentials(page, role, password = loadRun().password) {
  // Livewire hazır olmadan gönderilirse form sayfayı düz GET ile yeniler; soğuk sunucuda bu olur.
  await page.goto('/admin/login', { waitUntil: 'networkidle' });
  await page.locator('input[type=email]').fill(emailFor(role));
  await page.locator('input[type=password]').fill(password);
  await page.locator('button[type=submit]').click();
}

/** MFA doğrulama kutusuna kodu yazar ve gönderir. */
export async function submitTotp(page, role) {
  const code = await nextTotp(role);
  const input = page.locator('input[autocomplete="one-time-code"], input[name*="code"], input[wire\\:model*="code"]').first();
  await input.waitFor();
  await input.fill(code);
  // Altı hane tamamlanınca form kendiliğinden gönderilir; gönderilmediyse düğmeyle tamamlanır.
  await page.waitForURL(/\/admin(\/?$|\/(?!login))/, { timeout: 5000 }).catch(async () => {
    await page.locator('button[type=submit]:visible').first().click();
  });
}

/** Arayüzden tam giriş: Sahip ve Yönetici için MFA kodu dahil. */
export async function loginAs(page, role) {
  await submitCredentials(page, role);
  if (role === 'owner' || role === 'admin') await submitTotp(page, role);
  await page.waitForURL(/\/admin(\/?$|\/(?!login))/);
}
