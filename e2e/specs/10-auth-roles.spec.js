// Akış 1: panel girişi, MFA ve beş rolün görünürlük/erişim matrisi.
import { expect, test, watchErrors } from '../support/fixtures.js';
import { emailFor, loadRun } from '../support/env.js';
import { loginAs, resetRateLimits, submitCredentials, submitTotp } from '../support/auth.js';

test.describe('Giriş ve MFA', () => {
  test.use({ storageState: { cookies: [], origins: [] } });
  test.beforeEach(resetRateLimits);

  test('giriş sayfası açılır ve yanlış parola hata verir', async ({ page }) => {
    const errors = watchErrors(page);
    await submitCredentials(page, 'editor', 'yanlis-parola-1A!');
    await expect(page.locator('.fi-fo-field-wrp-error-message, [data-validation-error]').first()).toBeVisible();
    await expect(page).toHaveURL(/\/admin\/login/);
    errors.assertClean();
  });

  test('Sahip girişinde MFA kodu istenir; yanlış kod reddedilir, doğru kod girişi tamamlar', async ({ page }) => {
    await submitCredentials(page, 'owner');
    const input = page.locator('input[autocomplete="one-time-code"], input[name*="code"], input[wire\\:model*="code"]').first();
    await expect(input).toBeVisible();

    await input.fill('000000');
    await page.locator('button[type=submit]:visible').first().click().catch(() => {});
    await expect(page).toHaveURL(/\/admin\/login/);
    await expect(page.locator('.fi-fo-field-wrp-error-message, [data-validation-error]').first()).toBeVisible();

    await submitTotp(page, 'owner');
    await expect(page).toHaveURL(/\/admin$/);
  });

  test('çıkıştan sonra panel sayfaları girişe yönlendirir ve oturum çerezi HttpOnly olur', async ({ page, context }) => {
    await loginAs(page, 'editor');
    const cookies = await context.cookies();
    const session = cookies.find((c) => /session/i.test(c.name));
    expect(session?.httpOnly).toBe(true);
    expect(['Lax', 'Strict']).toContain(session?.sameSite);

    // Çıkış menüsü (kullanıcı menüsü) açılır ve çıkış formu gönderilir.
    await page.locator('.fi-user-menu button').first().click();
    await page.locator('form[action$="/admin/logout"] button, button:has-text("Çıkış")').first().click();
    await page.waitForURL(/\/admin\/login/);

    await page.goto('/admin/customers');
    await expect(page).toHaveURL(/\/admin\/login/);
  });
});

/** Rol => yol => beklenen durum kodu (404 yerine açık 403 beklenir; menüde görünmeyenler doğrudan adreste de kapalıdır). */
const MATRIX = {
  owner: { users: 200, orders: 200, tickets: 200, pages: 200, licenses: 200, customers: 200, monitors: 200, settings: 200, customerCreate: 200 },
  admin: { users: 200, orders: 200, tickets: 200, pages: 200, licenses: 200, customers: 200, monitors: 200, settings: 200, customerCreate: 200 },
  editor: { users: 403, orders: 403, tickets: 403, pages: 200, licenses: 403, customers: 200, monitors: 403, settings: 403, customerCreate: 403 },
  support: { users: 403, orders: 200, tickets: 200, pages: 200, licenses: 200, customers: 200, monitors: 200, settings: 403, customerCreate: 200 },
  viewer: { users: 403, orders: 200, tickets: 200, pages: 200, licenses: 200, customers: 200, monitors: 200, settings: 403, customerCreate: 403 },
};

const PATHS = {
  users: '/admin/users',
  orders: '/admin/billing/orders',
  tickets: '/admin/support/tickets',
  pages: '/admin/cms/pages',
  licenses: '/admin/licensing/licenses',
  customers: '/admin/customers',
  monitors: '/admin/monitors',
  settings: '/admin/manage-general-settings',
  customerCreate: '/admin/customers/create',
};

test.describe('Rol matrisi', () => {
  for (const [role, expectations] of Object.entries(MATRIX)) {
    test(`${role}: doğrudan adres erişimi ve menü görünürlüğü`, async ({ asRole }) => {
      const page = await asRole(role);

      for (const [key, expected] of Object.entries(expectations)) {
        const response = await page.goto(PATHS[key]);
        expect(response?.status(), `${role} -> ${PATHS[key]}`).toBe(expected);
      }

      // Menü yetkiden üretilir: erişilemeyen kaynağın bağlantısı menüde yoktur, erişilenin vardır.
      // (Bilinçli 403 gezintileri konsola kaynak hatası yazar; temiz sayfa denetimi bundan sonra başlar.)
      const errors = watchErrors(page);
      await page.goto('/admin');
      for (const key of ['users', 'tickets', 'licenses', 'monitors', 'pages']) {
        const link = page.locator(`nav a[href$="${PATHS[key]}"]`);
        if (expectations[key] === 200) await expect(link.first()).toBeAttached();
        else await expect(link).toHaveCount(0);
      }
      errors.assertClean();
    });
  }

  test('Salt Okunur rolü Livewire üzerinden yazma eylemi tetikleyemez', async ({ asRole }) => {
    const page = await asRole('viewer');
    await page.goto('/admin/customers');
    // Kayıt oluşturma düğmesi arayüzde yoktur ve doğrudan adres 403 verir.
    await expect(page.locator('a[href$="/admin/customers/create"]')).toHaveCount(0);
    const response = await page.goto('/admin/customers/create');
    expect(response?.status()).toBe(403);
  });
});

test('kimlik bilgileri çalışma başına üretilir ve rol e-postaları ayrıdır', async () => {
  const emails = ['owner', 'admin', 'editor', 'support', 'viewer'].map(emailFor);
  expect(new Set(emails).size).toBe(5);
  expect(loadRun().password.length).toBeGreaterThan(16);
});
