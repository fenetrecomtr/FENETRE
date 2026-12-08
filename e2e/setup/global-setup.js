import { chromium } from '@playwright/test';
import fs from 'node:fs';
import { AUTH_DIR, BASE_URL, ROLES } from '../support/env.js';
import { loginAs, resetRateLimits, statePath } from '../support/auth.js';
import { start } from './stack.js';

/**
 * Yığını kurar ve her rol için arayüzden gerçek giriş yapıp oturum durumunu saklar.
 * `E2E_REUSE=1`: hâlâ çalışan bir yığını yeniden kullanır (geliştirme hızı için; kurulum ve yıkım atlanır).
 */
export default async function globalSetup() {
  if (process.env.E2E_REUSE === '1') return;
  await start();
  fs.mkdirSync(AUTH_DIR, { recursive: true });

  const browser = await chromium.launch();
  try {
    for (const role of ROLES) {
      const context = await browser.newContext({ baseURL: BASE_URL, locale: 'tr-TR' });
      const page = await context.newPage();
      await loginAs(page, role);
      await context.storageState({ path: statePath(role) });
      await context.close();
    }
  } finally {
    await browser.close();
    resetRateLimits();
  }
}
