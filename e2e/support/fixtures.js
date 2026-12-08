// Ortak test uzantısı: rol bazlı oturum, konsol/ağ hatası denetimi ve görsel anlık görüntü yardımcıları.
import { test as base, expect } from '@playwright/test';
import { loadRun, BASE_URL, PUPPET_URL } from './env.js';
import { statePath } from './auth.js';
import { query } from './artisan.js';

/**
 * İzinli konsol/ağ gürültüsü: TEK yerde, gerekçeli.
 */
const ALLOWLIST = [
  /Failed to load resource: the server responded with a status of (401|419)/, // oturumsuz Livewire/API denemeleri bilinçli sınanır
];

export const test = base.extend({
  run: async ({}, use) => use(loadRun()),

  /** Rol bazlı yeni bağlam: `asRole('support')` -> sayfa. */
  asRole: async ({ browser, baseURL }, use) => {
    const contexts = [];
    await use(async (role, options = {}) => {
      const context = await browser.newContext({ baseURL, storageState: statePath(role), ...options });
      contexts.push(context);
      return context.newPage();
    });
    for (const context of contexts) await context.close();
  },
});

export { expect, BASE_URL, PUPPET_URL, query };

/** Kukla sağlayıcı kontrol çağrısı. */
export async function puppet(pathname, body) {
  const run = loadRun();
  const response = await fetch(`${PUPPET_URL}${pathname}`, {
    method: body === undefined ? 'GET' : 'POST',
    headers: { 'x-puppet-token': run.puppetToken, 'content-type': 'application/json' },
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  return response.json();
}

/** Sayfa konsol hatalarını ve 5xx yanıtlarını toplar; `assertClean()` hata varsa başarısız olur. */
export function watchErrors(page) {
  const problems = [];
  page.on('pageerror', (error) => problems.push(`pageerror: ${error.message}`));
  page.on('console', (message) => {
    if (message.type() === 'error' && !ALLOWLIST.some((rx) => rx.test(message.text()))) problems.push(`console: ${message.text()}`);
  });
  page.on('response', (response) => {
    if (response.status() >= 500) problems.push(`http ${response.status()}: ${response.url()}`);
  });
  return { assertClean: () => expect(problems).toEqual([]), problems };
}
