// Dayanıklılık (gerçek tarayıcı): hizmet çalışanı denetimindeyken form yanıtı kaybolmaz, çevrimdışı sayfa istenen dilde
// açılır, destek formları betik gecikse ya da istek başarısız olsa da girileni korur, bot doğrulaması ve belirteç ucu
// takılınca kullanıcı çıkmazda kalmaz.
import { spawn } from 'node:child_process';
import path from 'node:path';
import { expect, test } from '../support/fixtures.js';
import { PORTS, PROJECT_ROOT, appEnv, loadRun } from '../support/env.js';
import { resetRateLimits } from '../support/auth.js';
import { t } from '../support/lang.js';

const LIVEWIRE_UPDATE = '**/livewire-*/update';
const LIVEWIRE_SCRIPT = /\/livewire-[^/]+\/livewire(\.csp)?(\.min)?\.js/;

/** Hizmet çalışanı sayfayı denetleyene dek bekler. */
async function controlled(page, url = '/') {
  await page.goto(url, { waitUntil: 'load' });
  await page.evaluate(() => navigator.serviceWorker.ready);
  await page.reload({ waitUntil: 'load' });
  await expect.poll(() => page.evaluate(() => Boolean(navigator.serviceWorker.controller))).toBe(true);
}

test.describe('hizmet çalışanı denetiminde gezinme', () => {
  // Satır içi hız sınırları aynı adresten gelen tüm istekler için ortaktır; önceki senaryoların sayacı taşınmaz.
  test.beforeEach(() => resetRateLimits());

  test('reddedilen gönderimde hata özeti (sayfa dilinde) ve eski girdi korunur', async ({ page }) => {
    await controlled(page);
    await page.goto('/de/passwort-vergessen/');
    await page.locator('#email').fill('abc');
    await page.getByRole('button', { name: t('accounts.forgot.submit', 'de') }).click();

    await expect(page.locator('a[href="#email"]')).toBeVisible();
    await expect(page.locator('#email')).toHaveValue('abc');
  });

  test('boş gönderim tarayıcı balonu yerine sunucunun hata özetini gösterir', async ({ page }) => {
    await page.goto('/de/passwort-vergessen/');
    await page.getByRole('button', { name: t('accounts.forgot.submit', 'de') }).click();

    await expect(page.locator('a[href="#email"]')).toBeVisible();
  });

  test('başarılı gönderimin bildirimi ilk gezinmede görünür', async ({ page }) => {
    await controlled(page);
    await page.goto('/en/forgot-password/');
    await page.locator('#email').fill(`nobody-${Date.now()}@example.test`);
    await page.getByRole('button', { name: t('accounts.forgot.submit', 'en') }).click();

    await expect(page.getByText(t('accounts.forgot.sent', 'en'))).toBeVisible();
  });

  test('çevrimdışıyken sayfa istenen dilde, dışlanan adresler uygulamanın çevrimdışı sayfasıyla açılır', async ({ page, context }) => {
    await controlled(page);
    await context.setOffline(true);

    await page.goto('/en/pricing/');
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');

    await page.goto('/support');
    await expect(page.locator('[data-reload-online]')).toBeVisible();

    await context.setOffline(false);
  });
});

test.describe('destek formları', () => {
  const email = '#support-lookup-email';
  const lookup = (page) => page.locator('[wire\\:id]').filter({ has: page.locator(email) });
  const submit = (page) => lookup(page).locator('button[type="submit"]');

  test('betik gecikirse düğme kapalıdır, yazılan metin korunur', async ({ page }) => {
    await page.route(LIVEWIRE_SCRIPT, async (route) => {
      await new Promise((resolve) => setTimeout(resolve, 6000));
      await route.continue();
    });
    await page.goto('/support', { waitUntil: 'commit' });
    await page.locator(email).fill('ziyaretci@example.test');

    await expect(submit(page)).toBeDisabled();
    await expect(lookup(page).locator('[data-script-wait]')).toBeVisible();
    await expect(submit(page)).toBeEnabled({ timeout: 20_000 });
    await expect(page.locator(email)).toHaveValue('ziyaretci@example.test');
  });

  test('betik yüklenemezse not görünür ve düz POST gönderilmez', async ({ page }) => {
    const posts = [];
    page.on('request', (request) => request.method() === 'POST' && posts.push(request.url()));
    await page.route(LIVEWIRE_SCRIPT, (route) => route.abort());
    await page.goto('/support', { waitUntil: 'load' });
    await page.locator(email).fill('ziyaretci@example.test');
    await page.locator(email).press('Enter');

    await expect(lookup(page).locator('[data-script-wait]')).toBeVisible();
    await expect(submit(page)).toBeDisabled();
    expect(posts.filter((url) => /\/support$/.test(url))).toEqual([]);
  });

  const failures = [
    { name: 'ağ', kind: 'network', handle: (route) => route.abort() },
    { name: 'süresi dolmuş sayfa', kind: 'expired', handle: (route) => route.fulfill({ status: 419, body: '' }) },
    { name: 'hız sınırı', kind: 'throttled', handle: (route) => route.fulfill({ status: 429, body: '' }) },
    { name: 'sunucu hatası', kind: 'server', handle: (route) => route.fulfill({ status: 500, body: '<h1>x</h1>' }) },
  ];

  const forms = [
    { name: 'talep bulma', field: email },
    { name: 'talep açma', field: '#support-email' },
  ];

  for (const form of forms) {
    for (const failure of failures) {
      test(`${form.name}: ${failure.name} satır içi uyarı verir, onay kutusu ve pencere açılmaz`, async ({ page }) => {
        const dialogs = [];
        page.on('dialog', (dialog) => {
          dialogs.push(dialog.message());
          dialog.dismiss();
        });
        await page.route(LIVEWIRE_UPDATE, failure.handle);
        await page.goto('/support?lang=en', { waitUntil: 'load' });
        const root = page.locator('[wire\\:id]').filter({ has: page.locator(form.field) });
        await page.locator(form.field).fill('ziyaretci@example.test');
        await root.locator('button[type="submit"]').click();

        await expect(root.locator('[data-request-error]')).toBeVisible();
        await expect(root.locator(`[data-request-message="${failure.kind}"]`)).toBeVisible();
        await expect(root.locator('button[type="submit"]')).toBeEnabled();
        await expect(page.locator(form.field)).toHaveValue('ziyaretci@example.test');
        await expect(page.locator('#livewire-error')).toHaveCount(0);
        expect(dialogs).toEqual([]);
      });
    }
  }
});

test.describe('bot doğrulaması', () => {
  const PROVIDER = 'https://challenges.cloudflare.com';
  const ORIGIN = `http://localhost:${PORTS.captcha}`;
  let server;

  test.beforeAll(async () => {
    const env = { ...appEnv(loadRun()), APP_URL: ORIGIN, TURNSTILE_ENABLED: 'true', TURNSTILE_SITE_KEY: 'e2e-site-key', TURNSTILE_SECRET_KEY: 'e2e-secret-key' };
    const router = path.join(PROJECT_ROOT, 'e2e/setup/router.php');
    server = spawn('php', ['-S', `localhost:${PORTS.captcha}`, router], { cwd: path.join(PROJECT_ROOT, 'public'), env, stdio: 'ignore' });
    await expect.poll(async () => (await fetch(`${ORIGIN}/up`).catch(() => null))?.status, { timeout: 30_000 }).toBe(200);
  });

  test.afterAll(() => {
    server?.kill('SIGTERM');
  });

  test('engellenen betik sonraki denemede yeniden istenir (ek CSP ortam ayarı olmadan)', async ({ page }) => {
    let blocked = true;
    await page.route(`${PROVIDER}/**`, (route) => (blocked
      ? route.abort()
      : route.fulfill({ contentType: 'text/javascript', body: "window.turnstile = { render: (box) => { box.textContent = 'ok'; return 'w'; }, reset: () => {} };" })));
    await page.goto(`${ORIGIN}/support?lang=de`, { waitUntil: 'load' });
    const message = page.locator('.ui-captcha [data-captcha-error]').first();
    await expect(message).toBeVisible();

    blocked = false;
    await page.locator('#support-lookup-email').focus();

    await expect(page.locator('#support-lookup-email').locator('xpath=ancestor::form').locator('[data-turnstile]')).toHaveText('ok');
  });
});

test('yanıt vermeyen belirteç ucu gönderimi sonsuza dek bekletmez', async ({ page }) => {
  await page.route('**/forms/token/**', () => {});
  await page.goto(`/${t('site.system_slugs.contact', 'tr')}/`, { waitUntil: 'load' });
  const form = page.locator('form[data-site-form]');
  await form.locator('[name="name"]').fill('Deneme Ziyaretçi');
  await form.locator('[name="email"]').fill('ziyaretci@example.test');
  await form.locator('[name="message"]').fill('Belirteç ucu yanıt vermese de form gönderilmelidir.');
  await form.locator('[name="consent"]').check();
  const sent = page.waitForRequest((request) => request.method() === 'POST' && request.url().includes('/forms/contact'), { timeout: 25_000 });
  await form.locator('button[type="submit"]').click();

  await sent;
});
