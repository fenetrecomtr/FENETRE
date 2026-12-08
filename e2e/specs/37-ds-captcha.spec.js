// Bot doğrulaması (`x-ui.captcha`) gerçek tarayıcıda: sağlayıcı betiği engellendiğinde dile uygun ileti, açık (Livewire)
// kipte çizime tema ve dilin geçmesi. Sağlayıcı ağa çıkmaz: istekler tarayıcıda engellenir ya da sahte betikle yanıtlanır.
// Anahtarlar yalnız bu dosyanın açtığı ikinci uygulama sunucusunda tanımlıdır; ana test örneği korumasız kalır.
import { spawn } from 'node:child_process';
import path from 'node:path';
import { expect, test } from '../support/fixtures.js';
import { PORTS, PROJECT_ROOT, appEnv, loadRun } from '../support/env.js';
import { t } from '../support/lang.js';

const PROVIDER = 'https://challenges.cloudflare.com';
const ORIGIN = `http://localhost:${PORTS.captcha}`;

/** Yalnız çizim seçeneklerini kaydeden sahte sağlayıcı betiği. */
const FAKE_SCRIPT = `window.turnstile = {
    render: (box, options) => { window.captchaOptions = { theme: options.theme, language: options.language, sitekey: options.sitekey }; box.textContent = 'ok'; return 'w1'; },
    reset: () => {},
};`;

let server;

test.beforeAll(async () => {
    const env = {
        ...appEnv(loadRun()),
        APP_URL: ORIGIN,
        TURNSTILE_ENABLED: 'true',
        TURNSTILE_SITE_KEY: 'e2e-site-key',
        TURNSTILE_SECRET_KEY: 'e2e-secret-key',
        CSP_EXTRA_SCRIPT_SOURCES: PROVIDER,
        CSP_EXTRA_FRAME_SOURCES: PROVIDER,
    };
    const router = path.join(PROJECT_ROOT, 'e2e/setup/router.php');
    server = spawn('php', ['-S', `localhost:${PORTS.captcha}`, router], { cwd: path.join(PROJECT_ROOT, 'public'), env, stdio: 'ignore' });

    await expect.poll(async () => (await fetch(`${ORIGIN}/up`).catch(() => null))?.status, { timeout: 30_000 }).toBe(200);
});

test.afterAll(() => {
    server?.kill('SIGTERM');
});

const PAGES = [
    { name: 'destek formu (açık kip)', url: '/support?lang=de' },
    { name: 'müşteri kaydı (otomatik kip)', url: '/de/registrieren/' },
];

for (const { name, url } of PAGES) {
    test(`${name}: sağlayıcı betiği engellenince sayfa dilinde ileti görünür`, async ({ page }) => {
        await page.route(`${PROVIDER}/**`, (route) => route.abort());
        await page.goto(`${ORIGIN}${url}`, { waitUntil: 'load' });
        const locale = await page.evaluate(() => document.documentElement.lang);
        const message = page.locator('.ui-captcha [data-captcha-error]').first();

        await expect(message).toBeVisible();
        await expect(message).toContainText(t('ds_primitives.captcha_load_error', locale));
    });
}

test('açık kip çizime açık temayı, sayfa dilini ve site anahtarını geçirir', async ({ page }) => {
    await page.route(`${PROVIDER}/**`, (route) => route.fulfill({ contentType: 'text/javascript', body: FAKE_SCRIPT }));
    await page.goto(`${ORIGIN}/support?lang=de`, { waitUntil: 'load' });

    await expect.poll(() => page.evaluate(() => window.captchaOptions)).toEqual({ theme: 'light', language: 'de', sitekey: 'e2e-site-key' });
    await expect(page.locator('.ui-captcha [data-captcha-error]').first()).toBeHidden();
});
