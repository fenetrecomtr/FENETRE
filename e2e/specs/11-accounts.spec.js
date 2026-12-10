// Hesap ekranları (gerçek tarayıcı): kayıt, e-posta doğrulama, giriş, müşteri alanı, çıkış, parola sıfırlama, yöneticinin
// herkese açık ekrandan girişi (MFA dahil), betiksiz akış, iki sütunlu yerleşim, erişilebilirlik ve önbellek kuralları.
import { expectAccessible } from '../support/a11y.js';
import { CUSTOMER_PASSWORD, openCustomerPage, signIn } from '../support/accounts.js';
import { artisan, query } from '../support/artisan.js';
import { nextTotp, resetRateLimits } from '../support/auth.js';
import { emailFor, loadRun } from '../support/env.js';
import { expect, test, watchErrors } from '../support/fixtures.js';
import { t } from '../support/lang.js';

const SCREENS = ['/giris/', '/kayit-ol/', '/sifremi-unuttum/', '/e-posta-dogrula/', '/en/login/', '/de/registrieren/', '/fr/mot-de-passe-oublie/', '/nl/inloggen/'];
const NEW_PASSWORD = 'Yeni-Parola-Ornek-2027';

const unique = (prefix) => `${prefix}-${loadRun().id}-${Date.now().toString(36)}@example.test`;
const submit = (page, field = '#email') => page.locator(`form:has(${field}) button[type="submit"]`).click();
const accountLink = (kind, email) => artisan(['e2e:account-link', kind, email]).trim();
// Sayfalar arası geçişi (`@view-transition`) başsız Chromium hızlı gezinmede iptal edip sayfa hatası yazar; sitenin her
// sayfasında aynıdır ve bu akışların konusu değildir.
const withoutTransitionNoise = (problems) => problems.filter((problem) => !problem.includes('ViewTransition opt-in disabled'));
const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

async function register(page, email) {
  await page.goto('/kayit-ol/');
  await page.locator('#name').fill('Örnek Müşteri');
  await page.locator('#email').fill(email);
  await page.locator('#password').fill(CUSTOMER_PASSWORD);
  await page.locator('#password_confirmation').fill(CUSTOMER_PASSWORD);
  await submit(page);
  await expect(page).toHaveURL(/\/e-posta-dogrula\/$/);
  await expect(page.getByText(t('accounts.verify.requested', 'tr'))).toBeVisible();
}

async function verify(page, email) {
  await page.goto(accountLink('verify', email));
  await page.locator('#password').fill(CUSTOMER_PASSWORD);
  await submit(page, '#password');
  await expect(page).toHaveURL(/\/hesabim\/$/);
}

async function logout(page) {
  await page.locator('.account-exit form button[type="submit"]:visible').first().click();
  await expect(page).toHaveURL(/\/giris\/$/);
  await page.goto('/hesabim/faturalar/');
  await expect(page).toHaveURL(/\/(giris|en\/login)\/$/);
}

test.beforeEach(() => resetRateLimits());

test('kayıt, e-posta doğrulama, müşteri alanı, çıkış ve yeniden giriş @cross', async ({ page }) => {
  const errors = watchErrors(page);
  const email = unique('yeni');

  await register(page, email);
  await verify(page, email);
  await logout(page);

  await signIn(page, email);
  await expect(page).toHaveURL(/\/hesabim\//);
  await logout(page);
  expect(query('select count(*) as total from users where email = ?', [email])[0].total).toBe(0);
  expect(withoutTransitionNoise(errors.problems)).toEqual([]);
});

test('parola sıfırlama: istek yanıtı aynıdır, bağlantı tek kullanımlıktır', async ({ page }) => {
  const email = unique('sifre');
  await register(page, email);
  await verify(page, email);
  await logout(page);

  for (const address of [email, unique('yok')]) {
    await page.goto('/sifremi-unuttum/');
    await page.locator('#email').fill(address);
    await submit(page);
    await expect(page.getByText(t('accounts.forgot.sent', 'tr'))).toBeVisible();
  }

  // Bağlantı iletisinin kotası ve aracının bekleme süresi sıfırlanır; sonra yeni jeton alınır.
  resetRateLimits();
  artisan(['e2e:account-reset-tokens']);
  const link = accountLink('password', email);

  await page.goto(link);
  await page.locator('#password').fill(NEW_PASSWORD);
  await page.locator('#password_confirmation').fill(NEW_PASSWORD);
  await submit(page, '#password');
  await expect(page.getByText(t('accounts.reset.done', 'tr'))).toBeVisible();

  expect((await page.goto(link)).status()).toBe(410);
  await signIn(page, email, NEW_PASSWORD);
  await expect(page).toHaveURL(/\/hesabim\//);
});

test('hatalı giriş hata özetiyle döner, e-posta korunur, parola korunmaz', async ({ page }) => {
  await signIn(page, unique('yok'), 'Yanlis-Parola-123');

  await expect(page).toHaveURL(/\/giris\/$/);
  await expect(page.locator('a[href="#email"]')).toBeVisible();
  await expect(page.locator('#email')).toHaveValue(/@example\.test$/);
  await expect(page.locator('#password')).toHaveValue('');
});

test('yönetici herkese açık ekrandan MFA ile panele girer', async ({ page }) => {
  await signIn(page, emailFor('admin'), loadRun().password);
  await expect(page).toHaveURL(/\/iki-adimli-dogrulama\/$/);
  await page.goto('/admin');
  await expect(page).toHaveURL(/\/admin\/login/);

  await page.goto('/iki-adimli-dogrulama/');
  await page.locator('#code').fill('000000');
  await submit(page, '#code');
  await expect(page.locator('a[href="#code"]')).toBeVisible();

  await page.locator('#code').fill(await nextTotp('admin'));
  await submit(page, '#code');
  await expect(page).toHaveURL(/\/admin\/?$/);
  await expect(page.locator('.fi-sidebar, .fi-topbar').first()).toBeVisible();
});

test('MFA zorunlu olmayan personel doğrudan panele girer ve müşteri alanına giremez', async ({ page }) => {
  await signIn(page, emailFor('editor'), loadRun().password);
  await expect(page).toHaveURL(/\/admin\/?$/);

  // Müşteri alanı personele açılmaz: giriş ekranına yönlenir, o da açık yönetim oturumunu panele gönderir.
  await page.goto('/hesabim/');
  await expect(page).toHaveURL(/\/admin\/?$/);
});

test('betiksiz: kayıt, doğrulama, giriş ve çıkış çalışır; parola düğmesi basılmaz', async ({ browser, baseURL }) => {
  const context = await browser.newContext({ baseURL, javaScriptEnabled: false, locale: 'tr-TR' });
  const page = await context.newPage();
  const email = unique('betiksiz');

  await register(page, email);
  await verify(page, email);
  await logout(page);
  await expect(page.locator('#password')).toHaveAttribute('type', 'password');
  await expect(page.locator('.ui-password-toggle')).toBeHidden();
  await signIn(page, email);
  await expect(page).toHaveURL(/\/hesabim\//);
  await context.close();
});

test('parola göster/gizle, büyük harf kilidi uyarısı ve gönderim beklemesi', async ({ page }) => {
  await page.goto('/giris/', { waitUntil: 'networkidle' });
  const password = page.locator('#password');
  const toggle = page.getByRole('button', { name: t('ds_primitives.password.show', 'tr') });

  await password.fill('deneme');
  await toggle.click();
  await expect(password).toHaveAttribute('type', 'text');
  await expect(toggle).toHaveAttribute('aria-pressed', 'true');
  await toggle.click();
  await expect(password).toHaveAttribute('type', 'password');

  await password.evaluate((input) => input.dispatchEvent(new KeyboardEvent('keydown', { key: 'A', modifierCapsLock: true, bubbles: true })));
  await expect(page.getByRole('status').filter({ hasText: t('ds_primitives.password.caps_lock', 'tr') })).toBeVisible();

  // Gezinme durdurulur (sayfanın kendi dinleyicisinden sonra): düğme meşgul görünür.
  await page.locator('form:has(#password)').evaluate((form) => form.addEventListener('submit', (event) => event.preventDefault()));
  const button = page.locator('form:has(#password) button[type="submit"]');
  await button.click();
  await expect(button).toHaveAttribute('aria-busy', 'true');
});

for (const path of SCREENS) {
  test(`erişilebilirlik, taşma, dizin ve önbellek kuralları: ${path}`, async ({ page }) => {
    const errors = watchErrors(page);

    for (const width of [360, 768, 1440]) {
      await page.setViewportSize({ width, height: 900 });
      const response = await page.goto(path, { waitUntil: 'networkidle' });

      expect(response.status()).toBe(200);
      expect(response.headers()['cache-control']).toContain('no-store');
      expect(response.headers()['x-robots-tag']).toContain('noindex');
      expect(await overflow(page), `${path} @${width}`).toBeLessThanOrEqual(0);
      await expect(page.locator('h1')).toHaveCount(1);
      await expect(page.locator('.ui-auth-aside')).toBeVisible({ visible: width >= 1024 });
      await test.info().attach(`${path.replaceAll('/', '_')}${width}`, { body: await page.screenshot({ fullPage: true }), contentType: 'image/png' });
    }

    await expectAccessible(page);
    errors.assertClean();
  });
}

test('hizmet çalışanı hesap ekranlarını ve müşteri alanını saklamaz', async ({ page }) => {
  await page.goto('/', { waitUntil: 'load' });
  await page.evaluate(() => navigator.serviceWorker.ready);
  await page.reload({ waitUntil: 'load' });
  await page.goto('/giris/', { waitUntil: 'load' });
  await openCustomerPage(page, 'profile');

  const stored = await page.evaluate(async () => {
    const found = [];

    for (const name of await caches.keys()) {
      for (const request of await (await caches.open(name)).keys()) {
        const { pathname } = new URL(request.url);
        if (/^\/(giris|kayit-ol|hesabim)(\/|$)/.test(pathname)) found.push(pathname);
      }
    }

    return found;
  });

  expect(stored).toEqual([]);
});
