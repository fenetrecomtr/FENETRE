// ERP kurulum sihirbazını (gerçek tarayıcı) uçtan uca sürer; lisans anahtarı alanı -> etkinleştirme dahil.
// Ortam: ERP_BASE_URL, ERP_TOKEN_FILE, WZ_DRIVER (ops.), WZ_DB_NAME, WZ_DB_USER, WZ_DB_PASS, WZ_KEY_FILE, WZ_ADMIN_EMAIL, WZ_ADMIN_PASS, OUT_DIR, PW_MODULE_DIR
// Çıktı: standart çıktıya tek satır JSON ({ok, steps, licenseStep}); parola/anahtar asla yazılmaz.
import { readFileSync, mkdirSync } from 'node:fs';
import { createRequire } from 'node:module';

const require = createRequire(`${process.env.PW_MODULE_DIR}/`);
const { chromium } = require('playwright');

const env = (name) => process.env[name] ?? '';
const steps = [];
const browser = await chromium.launch();
const page = await (await browser.newContext({ viewport: { width: 1280, height: 900 } })).newPage();
mkdirSync(env('OUT_DIR'), { recursive: true });

/** Bir sihirbaz adımının form gönderimini çalıştırır ve sonraki adımın belirmesini bekler. */
async function submit(name, formAction, nextSelector) {
  await page.locator(`form[wire\\:submit="${formAction}"] button[type=submit]`).first().click();
  await page.locator(nextSelector).first().waitFor({ state: 'visible', timeout: 120000 });
  steps.push(name);
}

let licenseStep = null;

try {
  await page.goto(`${env('ERP_BASE_URL')}/install`);
  await page.locator('#token').fill(readFileSync(env('ERP_TOKEN_FILE'), 'utf8').trim());
  await submit('token', 'checkToken', 'button[wire\\:click="passCheck"]');

  await page.locator('button[wire\\:click="passCheck"]').click();
  await page.locator('#database').waitFor({ state: 'visible', timeout: 60000 });
  steps.push('check');

  // WZ_DRIVER=sqlite: yalnız dosya adı girilir (sunucu/kullanıcı alanları yoktur); varsayılan mysql.
  const driver = env('WZ_DRIVER') || 'mysql';
  await page.locator('#driver').selectOption(driver);
  if (driver === 'mysql') {
    await page.locator('#host').fill('127.0.0.1');
    await page.locator('#port').fill('3306');
    await page.locator('#username').fill(env('WZ_DB_USER'));
    await page.locator('#password').fill(env('WZ_DB_PASS'));
  }
  await page.locator('#database').fill(env('WZ_DB_NAME'));
  await submit('database', 'saveDatabase', '#license_key');

  // Lisans adımı: gerçek anahtar + alan adı doğrulaması (sunucu 1116).
  await page.locator('#license_key').fill(readFileSync(env('WZ_KEY_FILE'), 'utf8').trim());
  await page.locator('form[wire\\:submit="activateLicense"] button[type=submit]').first().click();
  await page.locator('#admin_password').waitFor({ state: 'visible', timeout: 60000 });
  licenseStep = 'accepted';
  steps.push('license');

  await page.locator('#name').fill('ERP Live Admin');
  await page.locator('#email').fill(env('WZ_ADMIN_EMAIL'));
  await page.locator('#admin_password').fill(env('WZ_ADMIN_PASS'));
  await submit('admin', 'saveAdmin', '#locale');

  await submit('language', 'saveLanguage', '#company_name');

  await page.locator('#company_name').fill('ERP Live Test Company');
  await page.locator('#country_code').fill('TR');
  const geo = page.locator('input[type=checkbox][wire\\:model="import_geo"]');
  if (await geo.isChecked()) await geo.uncheck();
  await submit('company', 'saveCompany', '#max_content_width');

  await submit('theme', 'saveTheme', 'form[wire\\:submit="savePortals"]');
  await submit('portals', 'savePortals', 'form[wire\\:submit="finishInstallation"]');

  await page.locator('form[wire\\:submit="finishInstallation"] button[type=submit]').first().click();
  await page.waitForFunction(() => !document.querySelector('form[wire\\:submit="finishInstallation"]'), null, { timeout: 120000 });
  steps.push('summary');

  await page.screenshot({ path: `${env('OUT_DIR')}/wizard-done.png` });
  console.log(JSON.stringify({ ok: true, steps, licenseStep }));
} catch (error) {
  await page.screenshot({ path: `${env('OUT_DIR')}/wizard-failed.png` }).catch(() => {});
  console.log(JSON.stringify({ ok: false, steps, licenseStep, error: String(error.message).split('\n')[0] }));
  process.exitCode = 1;
} finally {
  await browser.close();
}
