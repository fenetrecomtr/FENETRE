// Akış 5: izleyici oluştur -> durumu düşür -> canlı pano ve olaylar -> halka açık durum sayfası.
// Denetim hedefleri yalnız 80/443 portlarındadır; yerel örnek bu portlara bağlanamadığı için ağ yerine sonuç,
// gerçek izleme motoruna `e2e:observe` ile verilir (durum makinesi, olay ve bildirim yolu üretimle aynıdır).
import { expect, test, watchErrors } from '../support/fixtures.js';
import { artisan } from '../support/artisan.js';
import { t } from '../support/lang.js';
import { confirmPasswordIfAsked, createCustomer } from '../support/flows.js';
import { field, pickOption } from '../support/filament.js';

/** Panelden izleyici sihirbazını doldurur (adres boş: kurulumun alan adı kullanılır); izleyicinin genel kimliğini döndürür. */
async function createMonitor(page, customerName, label, domain) {
  await page.goto('/admin/monitors/create', { waitUntil: 'networkidle' });
  await pickOption(page, 'Müşteri', customerName);
  await page.getByText('Yeni Kurulum', { exact: true }).click();
  await field(page, 'Kurulum Etiketi').locator('input').fill(label);
  await field(page, 'Alan Adı').locator('input').fill(domain);
  await page.locator('button:has-text("İleri")').click();
  await page.locator('button:has-text("İleri")').click();
  // Ağ çıkışı yok: kayıt sonrası anlık gerçek denetim kapatılır (sonuçlar `e2e:observe` ile verilir).
  const immediateCheck = field(page, 'Kaydettikten sonra hemen kontrol et').locator('button[role=switch]');
  if ((await immediateCheck.getAttribute('aria-checked')) === 'true') await immediateCheck.click();
  await page.locator('button:has-text("Oluştur")').first().click();
  await page.waitForURL(/\/admin\/monitors\/(?!create)[^/]+$/);
  return page.url().split('/').pop();
}

/** Durum rozeti: etiket `lang/tr/monitoring.php` dosyasından okunur (arayüzde CSS ile büyük harf görünür). */
const stateBadge = (page, state) => page.locator('.fi-badge', { hasText: t(`monitoring.states.${state}`) }).first();

test('izleyici Up olur, kesintide Down olur; canlı pano ve olaylar yansıtır', async ({ asRole }) => {
  const page = await asRole('owner');
  const stamp = Date.now().toString(36);
  const customer = `E2E Izleme ${stamp}`;
  const label = `E2E izleyici ${stamp}`;

  await createCustomer(page, customer, `izleme-${stamp}@example.test`);
  const publicId = await createMonitor(page, customer, label, `izleme-${stamp}.example.test`);

  // Sağlıklı sonuç: Up.
  artisan(['e2e:observe', publicId, 'ok', '--times=3']);
  await page.goto(`/admin/monitors/${publicId}`, { waitUntil: 'networkidle' });
  await expect(stateBadge(page, 'up')).toBeVisible();

  // Kesinti: eşik kadar ardışık başarısız denetim sonrası Down ve açık olay.
  artisan(['e2e:observe', publicId, 'fail', '--times=6']);
  await page.reload({ waitUntil: 'networkidle' });
  await expect(stateBadge(page, 'down')).toBeVisible();

  const errors = watchErrors(page);
  await page.goto('/admin/monitoring-live', { waitUntil: 'networkidle' });
  await expect(page.getByText(label).first()).toBeVisible();
  await page.goto('/admin/incidents', { waitUntil: 'networkidle' });
  await expect(page.locator('.fi-ta-row', { hasText: label }).first()).toBeVisible();

  // Durum sayfası ayardan açılır (görünümü yok; bileşen verisi yenilenir).
  await page.goto('/admin/monitoring-settings', { waitUntil: 'networkidle' });
  const toggle = field(page, 'Halka Açık Durum Sayfası').locator('button[role=switch]');
  if ((await toggle.getAttribute('aria-checked')) !== 'true') await toggle.click();
  await page.locator('button:has-text("Kaydet")').first().click();
  await confirmPasswordIfAsked(page);
  await expect(page.locator('.fi-no-notification').first()).toBeVisible();
  artisan(['monitoring:status-refresh']);

  // Toparlanma: başarılı sonuçlar izleyiciyi Down'dan çıkarır; yakın geçmişte hata olduğundan önce "Yavaşlayan"
  // (aralıklı hata) görünebilir, hata penceresi temizlenince Up olur.
  artisan(['e2e:observe', publicId, 'ok', '--times=4']);
  await page.goto(`/admin/monitors/${publicId}`, { waitUntil: 'networkidle' });
  await expect(stateBadge(page, 'degraded').or(stateBadge(page, 'up'))).toBeVisible();
  await expect(stateBadge(page, 'down')).toHaveCount(0);
  errors.assertClean();
});
