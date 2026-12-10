// Katmanlar ve gezinme: komut paleti, seçim listesi, toast, ipucu, bantlar, mobil menü, alt sekme çubuğu, alt bilgi.
// Bileşen davranışları stil rehberinin gerçek örnekleri üzerinde (gerekirse kopyalanıp yeniden bağlanarak) sınanır.
import AxeBuilder from '@axe-core/playwright';
import { expect, test, watchErrors } from '../support/fixtures.js';

const LOCALES = ['tr', 'en', 'de', 'fr', 'nl'];
const home = (locale) => (locale === 'tr' ? '/' : `/${locale}/`);
const ready = async (page, path) => {
  await page.goto(path, { waitUntil: 'networkidle' });
};

/** Yatay taşma (piksel). */
const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

/** Sayfaya işaretleme ekler; Alpine yeni düğümleri kendiliğinden bağlar. */
const mount = async (page, html) => {
  await page.evaluate((markup) => {
    const host = document.createElement('div');
    host.id = 'wp3-host';
    host.innerHTML = markup;
    document.querySelector('main').prepend(host);
  }, html);
};

test.describe('komut paleti her sayfada', () => {
  for (const locale of LOCALES) {
    test(`Ctrl+K ve Meta+K açar, Esc odağı döndürür: ${locale}`, async ({ page }) => {
      for (const path of [home(locale), `${home(locale)}blog/`, `/support?lang=${locale}`]) {
        await ready(page, path);
        await expect(page.locator('dialog.ui-command')).toHaveCount(1);

        for (const chord of ['Control+k', 'Meta+k']) {
          await page.locator('.ui-header-brand').focus();
          await page.keyboard.press(chord);
          await expect(page.locator('dialog.ui-command')).toBeVisible();
          await page.keyboard.press('Escape');
          await expect(page.locator('dialog.ui-command')).toBeHidden();
          await expect(page.locator('.ui-header-brand')).toBeFocused();
        }
      }
    });
  }

  test('JavaScript kapalıyken arama bağlantısı arama sayfasına gider', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, javaScriptEnabled: false, viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();
    await page.goto('/');
    await page.locator('.ui-header a[data-ui-command-open]').first().click();
    await expect(page).toHaveURL(/\/search\/?/);
    await context.close();
  });

  test('mobil menüden açılan paletten çıkınca odak menü düğmesine döner', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 800 });
    await ready(page, '/');
    await page.locator('.ui-mobile-menu > summary').click();
    await page.locator('.ui-mobile-menu-foot a[data-ui-command-open]').click();
    await expect(page.locator('dialog.ui-command')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('.ui-mobile-menu > summary')).toBeFocused();
  });
});

test.describe('üst çubuk', () => {
  test('hover ile açılan menü, odak gövdedeyken Esc ile kapanır', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await ready(page, '/');
    const item = page.locator('.ui-nav-disclosure').first();
    await item.locator(':scope > summary').hover();
    await expect(item).toHaveJSProperty('open', true);
    await page.keyboard.press('Escape');
    await expect(item).toHaveJSProperty('open', false);
    expect(await page.evaluate(() => document.activeElement === document.body)).toBe(true);
  });

  test('sığmayan öğeler "Daha Fazla" menüsünde erişilebilir; JavaScript kapalıyken menü satıra sarar', async ({ page, browser, baseURL }) => {
    await page.setViewportSize({ width: 1024, height: 800 });
    await ready(page, '/de/');
    const total = await page.locator('.ui-header-list > li:not(.ui-header-more)').count();
    const hidden = page.locator('.ui-header-list > li:not(.ui-header-more)[hidden]');

    // 1024 px masaüstü menüsünün en dar genişliğidir; öğeler sığarsa "Daha Fazla" dalı sınanamaz. Bu sessiz geçmesin diye not düşülür.
    if ((await hidden.count()) === 0) {
      test.info().annotations.push({ type: 'daha-fazla-sinanmadi', description: 'Menü 1024 px genişlikte sığdı; "Daha Fazla" dalı bu koşuda doğrulanmadı.' });
    } else {
      const more = page.locator('.ui-header-more > details');
      await more.locator(':scope > summary').focus();
      await page.keyboard.press('ArrowDown');
      await expect(more.locator('a[href]').first()).toBeFocused();
      expect(await more.locator('a[href]').count()).toBeGreaterThanOrEqual(await hidden.count());
    }

    const context = await browser.newContext({ baseURL, javaScriptEnabled: false, viewport: { width: 1024, height: 800 } });
    const plain = await context.newPage();
    await plain.goto('/de/');
    await expect(plain.locator('.ui-header-list > li:not(.ui-header-more):visible')).toHaveCount(total);
    expect(await overflow(plain)).toBeLessThanOrEqual(1);
    await context.close();
  });

  for (const locale of LOCALES) {
    for (const width of [320, 360, 1024, 1280, 1440, 3840]) {
      test(`yatay taşma ve kesilen eylem yok: ${locale} @ ${width}`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        const errors = watchErrors(page);
        await ready(page, home(locale));
        expect(await overflow(page)).toBeLessThanOrEqual(1);
        // Görünen marka, menü öğeleri ve eylemler görünüm alanında kalır ve üst üste binmez.
        const boxes = await page.$$eval('.ui-header-brand, .ui-header-list > li, .ui-header-actions > *, .ui-mobile-menu > summary', (nodes) => nodes
          .filter((node) => node.checkVisibility())
          .map((node) => ({ name: node.textContent.trim().slice(0, 20), left: node.getBoundingClientRect().left, right: node.getBoundingClientRect().right }))
          .sort((a, b) => a.left - b.left));
        expect(boxes.filter((box, index) => box.right > width + 1 || (index > 0 && box.left < boxes[index - 1].right - 1))).toEqual([]);
        errors.assertClean();
      });
    }
  }
});

test.describe('mobil menü', () => {
  test('açıkken klavye ve işaretçi aynı öğelere ulaşır', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 780 });
    await ready(page, '/');
    const summary = page.locator('.ui-mobile-menu > summary');
    // Ad sabittir; açık/kapalı durumunu <summary> kendisi bildirir.
    await expect(summary).toHaveAccessibleName('Menü');
    await expect(page.locator('.ui-mobile-menu')).toHaveJSProperty('open', false);
    await summary.click();
    await expect(summary).toHaveAccessibleName('Menü');
    await expect(page.locator('.ui-mobile-menu')).toHaveJSProperty('open', true);
    // `main` sayfa çerçevesinin içindedir: çerçeve `inert` olur, `main` etkisizliği ondan miras alır.
    await expect.poll(() => page.evaluate(() => document.querySelector('main').closest('[inert]') !== null)).toBe(true);
    await expect(page.locator('.ui-tabbar')).toBeHidden();

    // Tab döngüsü yalnız marka bağlantısı ile menüde kalır.
    for (let step = 0; step < 40; step += 1) {
      await page.keyboard.press('Tab');
      expect(await page.evaluate(() => Boolean(document.activeElement.closest('.ui-mobile-menu, .ui-header-brand')))).toBe(true);
    }

    // İlk eylem bağlantı listesinin hemen altındadır (büyük orta boşluk yok).
    const gap = await page.evaluate(() => {
      const foot = document.querySelector('.ui-mobile-menu-foot');
      return foot.getBoundingClientRect().top - foot.previousElementSibling.getBoundingClientRect().bottom;
    });
    expect(gap).toBeLessThanOrEqual(24);

    await page.keyboard.press('Escape');
    await expect.poll(() => page.evaluate(() => document.querySelector('main').closest('[inert]') !== null)).toBe(false);
    await expect(summary).toBeFocused();
  });
});

test.describe('alt sekme çubuğu', () => {
  for (const locale of LOCALES) {
    for (const width of [320, 360]) {
      test(`etiketler tek satır, ikonlar aynı hizada: ${locale} @ ${width}`, async ({ page }) => {
        await page.setViewportSize({ width, height: 800 });
        await ready(page, home(locale));
        const cells = await page.$$eval('.ui-tabbar-list .ui-tabbar-item', (items) => items.map((item) => {
          const label = item.querySelector('.ui-tabbar-label');
          return {
            text: label.textContent.trim(),
            lines: Math.round(label.getBoundingClientRect().height / parseFloat(getComputedStyle(label).lineHeight)),
            icon: Math.round(item.querySelector('.ui-tabbar-icon').getBoundingClientRect().top),
            height: Math.round(item.getBoundingClientRect().height),
          };
        }));
        expect(cells.filter((cell) => cell.lines !== 1)).toEqual([]);
        expect(new Set(cells.map((cell) => cell.icon)).size).toBe(1);
        expect(new Set(cells.map((cell) => cell.height)).size).toBe(1);
      });
    }
  }
});

test.describe('seçim listesi', () => {
  test.beforeEach(async ({ page }) => ready(page, '/_design/overlays'));

  test('kapalıyken yazılan harf açıp eşleşir; aramalı kip APG niteliklerini taşır', async ({ page }) => {
    const root = page.locator('.ui-select-menu:has(#sg-select)');
    const trigger = root.locator('[role=combobox]').first();
    await trigger.focus();
    await page.keyboard.press('End');
    await expect(trigger).toHaveAttribute('aria-expanded', 'true');
    await page.keyboard.press('Escape');
    await expect(trigger).toBeFocused();

    const searchable = page.locator('.ui-select-menu:has(#sg-combobox)');
    await searchable.locator('[role=combobox]').first().click();
    const search = searchable.locator('input[aria-autocomplete=list]');
    await expect(search).toHaveAttribute('role', 'combobox');
    await expect(search).toHaveAttribute('aria-expanded', 'true');
  });

  test('Türkçe büyük I ve İ doğru eşleşir', async ({ page }) => {
    await page.evaluate(() => { document.documentElement.lang = 'tr'; });
    await mount(page, '<div class="ui-select-menu" x-data="uiSelect" data-searchable="true"><span class="ui-select"><select aria-label="Şehir"><option value="a">Isparta</option><option value="b">İzmir</option></select></span><template data-ui-select-check><span></span></template></div>');
    const root = page.locator('#wp3-host .ui-select-menu');
    await root.locator('[role=combobox]').first().click();
    await root.locator('input[aria-autocomplete=list]').fill('ı');
    await expect(root.locator('[role=option]:visible')).toHaveText(['Isparta']);
    await root.locator('input[aria-autocomplete=list]').fill('i');
    await expect(root.locator('[role=option]:visible')).toHaveText(['İzmir']);
  });

  test('zorunluluk, açıklama ve geçersizlik tetikleyiciye yansır; geçerli seçim temizler', async ({ page }) => {
    await mount(page, '<form><p id="wp3-help">Yardım</p><div class="ui-field"><div class="ui-select-menu" x-data="uiSelect"><span class="ui-select"><select name="s" required aria-describedby="wp3-help" aria-label="Plan"><option value="">Seçin</option><option value="1">Bir</option></select></span><template data-ui-select-check><span></span></template><template data-ui-select-error><p class="ui-field-error" data-ui-select-client><span data-ui-select-message></span></p></template></div></div><button>Gönder</button></form>');
    const trigger = page.locator('#wp3-host [role=combobox]');
    await expect(trigger).toHaveAttribute('aria-required', 'true');
    await expect(trigger).toHaveAttribute('aria-describedby', /wp3-help/);
    await page.locator('#wp3-host button:not([role])').last().click();
    await expect(trigger).toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('#wp3-host .ui-field-error')).toBeVisible();
    await expect(trigger).toBeFocused();
    await trigger.click();
    await page.locator('#wp3-host [role=option]', { hasText: 'Bir' }).click();
    await expect(trigger).not.toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('#wp3-host .ui-field-error')).toHaveCount(0);
    await expect(trigger).toContainText('Bir');
  });
});

test.describe('seçim listesi yeniden çizim', () => {
  test('sunucu yeniden çizimi (nitelik, seçenek, silinen düğme) görünüme yansır', async ({ page }) => {
    await ready(page, '/_design/overlays');
    const root = page.locator('.ui-select-menu:has(#sg-select)');
    const trigger = root.locator('button[role=combobox]');
    await page.evaluate(() => {
      const select = document.querySelector('#sg-select');
      select.setAttribute('aria-invalid', 'true');
      select.setAttribute('aria-describedby', 'sg-error');
      select.options[select.selectedIndex].textContent = 'Yenilendi';
    });
    await expect(trigger).toHaveAttribute('aria-invalid', 'true');
    await expect(trigger).toHaveAttribute('aria-describedby', /sg-error/);
    await expect(trigger).toContainText('Yenilendi');
    await trigger.evaluate((node) => node.remove());
    await expect(root.locator('button[role=combobox]')).toContainText('Yenilendi');
    await expect(root.locator('button[role=combobox]')).toHaveCount(1);
  });
});

test.describe('onay tercihi ve ekran okuyucu adları', () => {
  test('karar sonrası düğme bandı yeniden açar; odak banda gider ve düğmeye döner', async ({ page, context }) => {
    await ready(page, '/');
    await mount(page, '<button type="button" id="wp3-reopen" data-consent-open>Çerez Tercihleri</button><section class="ui-consent" x-data="consentBanner" data-cookie="wp3_consent" aria-label="Çerez" hidden><button type="button" data-consent="granted">Kabul Et</button><button type="button" data-consent="denied">Reddet</button></section>');
    const band = page.locator('#wp3-host .ui-consent');
    await band.locator('[data-consent=denied]').click();
    await expect(band).toBeHidden();
    await page.locator('#wp3-reopen').click();
    await expect(band).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(page.locator('#wp3-reopen')).toBeFocused();
    await page.locator('#wp3-reopen').click();
    await band.locator('[data-consent=granted]').click();
    await expect(page.locator('#wp3-reopen')).toBeFocused();
    expect((await context.cookies()).find((cookie) => cookie.name === 'wp3_consent')?.value).toBe('granted');
  });

  test('dil adı kendi dilinde, etkin sekme ve üst menü adlıdır', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await ready(page, '/');
    await expect(page.locator('.ui-footer .ui-lang-chips [data-locale=de] [lang=de]')).toHaveText('Deutsch');
    await expect(page.locator('.ui-footer .ui-lang-chips [data-locale=de]')).not.toHaveAttribute('lang', /.+/);
    await ready(page, '/erp/');
    await expect(page.locator('.ui-nav-disclosure[data-active] > summary').first()).toHaveAccessibleName(/geçerli bölüm/);
  });
});

test.describe('toast', () => {
  test('canlı bölgeler baştan vardır; hata toast\'ı kalır, F8 gider ve döner', async ({ page }) => {
    await page.clock.install();
    await ready(page, '/_design/overlays');
    const toaster = page.locator('.ui-toaster').first();
    await expect(toaster.locator('[data-ui-toast-live]')).toHaveCount(2);
    const opener = page.locator('.ui-header a, a[href]').first();
    await opener.focus();
    await page.evaluate(() => {
      document.dispatchEvent(new CustomEvent('ui:toast', { detail: { variant: 'destructive', title: 'Kalıcı' } }));
      document.dispatchEvent(new CustomEvent('ui:toast', { detail: { variant: 'success', title: 'Geçici' } }));
    });
    await page.clock.runFor(1000);
    await expect(toaster.locator('[data-ui-toast-live="assertive"]')).toContainText('Kalıcı');
    await expect(toaster.locator('[data-ui-toast-live="polite"]')).toContainText('Geçici');
    await page.clock.runFor(16000);
    await expect(toaster.locator('.ui-toast', { hasText: 'Kalıcı' })).toBeVisible();
    await expect(toaster.locator('.ui-toast', { hasText: 'Geçici' })).toHaveCount(0);
    await page.keyboard.press('F8');
    await expect(toaster).toBeFocused();
    await page.keyboard.press('F8');
    await expect(opener).toBeFocused();
  });

  test('modal pencere açıkken pencere içindeki bölgede duyurulur', async ({ page }) => {
    await ready(page, '/_design/overlays');
    await page.locator('[aria-controls="sg-dialog"]').click();
    await page.evaluate(() => document.dispatchEvent(new CustomEvent('ui:toast', { detail: { variant: 'info', title: 'Pencerede' } })));
    await expect(page.locator('#sg-dialog [data-ui-toast-live="polite"]')).toContainText('Pencerede');
  });
});

test.describe('pencere ve ipucu', () => {
  test('ilk Esc ipucunu, ikincisi pencereyi kapatır; form verisi korunur', async ({ page }) => {
    await ready(page, '/_design/overlays');
    await page.evaluate(() => {
      const tip = document.querySelector('.ui-tooltip').cloneNode(true);
      tip.id = 'wp3-tip';
      tip.querySelector('[role=tooltip]').id = 'wp3-tip-text';
      document.querySelector('#sg-dialog .ui-dialog-body').append(tip);
    });
    await page.locator('[aria-controls="sg-dialog"]').click();
    await page.locator('#sg-dialog-name').fill('Veri');
    // Gerçek klavye yolu: betikle verilen odak `:focus-visible` saymayabilir (son girdi fare); Tab sayar.
    await page.locator('#sg-dialog-name').focus();
    await page.keyboard.press('Tab');
    await expect(page.locator('#wp3-tip button')).toBeFocused();
    await expect(page.locator('#wp3-tip [role=tooltip]')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#wp3-tip [role=tooltip]')).toBeHidden();
    await expect(page.locator('#sg-dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#sg-dialog')).toBeHidden();
    await expect(page.locator('#sg-dialog-name')).toHaveValue('Veri');
  });

  test('taşan, odaklanacak öğesi olmayan gövde klavyeyle kaydırılan bölge olur', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 420 });
    await ready(page, '/_design/overlays');
    await page.locator('[aria-controls="sg-dialog-lg"]').click();
    const region = page.locator('#sg-dialog-lg [data-ui-scroll]');
    await expect(region).toHaveAttribute('tabindex', '0');
    await expect(region).toHaveAttribute('role', 'region');
    await region.focus();
    await page.keyboard.press('End');
    await expect.poll(() => region.evaluate((node) => Math.ceil(node.scrollTop + node.clientHeight) >= node.scrollHeight)).toBe(true);
  });

  test('320x256: panelin tamamı kayar, sona klavyeyle gidilir, axe ihlali yok', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 256 });
    await ready(page, '/_design/overlays');
    await page.locator('[aria-controls="sg-dialog-lg"]').click();
    const result = await new AxeBuilder({ page }).include('#sg-dialog-lg').withRules(['scrollable-region-focusable']).analyze();
    expect(result.violations).toEqual([]);
    await page.locator('#sg-dialog-lg .ui-dialog-footer button').focus();
    await expect(page.locator('#sg-dialog-lg .ui-dialog-footer button')).toBeInViewport();
  });

  test('hover kartı dört yönde açıkken kaymaz; ipucu yerleşimleri hizalıdır', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await ready(page, '/_design/overlays');
    const card = page.locator('.ui-hover-card[data-placement="top"]').first();

    if (await card.count()) {
      await card.locator('a, button').first().focus();
      await expect(card.locator('.ui-hover-card-content')).toHaveCSS('translate', /^0px( 0px)?$/);
    }

    // Konumlandırma çapa (position-area) ya da yedek mutlak konumla yapılabilir; sınanan şey yöntem değil, ölçülen yerleşimdir:
    // ipucu tetikleyiciye yönüne göre bitişik, eksende ortalı ve görünüm alanı içindedir.
    for (const placement of ['top', 'bottom', 'left', 'right']) {
      const tip = page.locator(`.ui-tooltip[data-placement="${placement}"]`).first();
      await tip.evaluate((node) => node.scrollIntoView({ block: 'center' }));
      const trigger = tip.locator('button, a').first();
      await trigger.focus();
      await expect(tip.locator('[role=tooltip]')).toBeVisible();
      await expect(tip.locator('[role=tooltip]')).toHaveCSS('opacity', '1');
      const geometry = await tip.evaluate((node) => {
        const target = node.querySelector('button, a').getBoundingClientRect();
        const box = node.querySelector('[role=tooltip]').getBoundingClientRect();

        return {
          target: { top: target.top, bottom: target.bottom, left: target.left, right: target.right },
          box: { top: box.top, bottom: box.bottom, left: box.left, right: box.right },
          viewport: { width: document.documentElement.clientWidth, height: window.innerHeight },
        };
      });
      const { target, box, viewport } = geometry;
      const centerX = (box.left + box.right) / 2 - (target.left + target.right) / 2;
      const centerY = (box.top + box.bottom) / 2 - (target.top + target.bottom) / 2;

      if (placement === 'top') expect(box.bottom, 'üstte').toBeLessThanOrEqual(target.top + 1);
      if (placement === 'bottom') expect(box.top, 'altta').toBeGreaterThanOrEqual(target.bottom - 1);
      if (placement === 'left') expect(box.right, 'solda').toBeLessThanOrEqual(target.left + 1);
      if (placement === 'right') expect(box.left, 'sağda').toBeGreaterThanOrEqual(target.right - 1);

      if (placement === 'top' || placement === 'bottom') expect(Math.abs(centerX), `${placement} yatay ortalı`).toBeLessThanOrEqual(2);
      else expect(Math.abs(centerY), `${placement} dikey ortalı`).toBeLessThanOrEqual(2);

      expect(box.left, `${placement} sol kenar`).toBeGreaterThanOrEqual(-1);
      expect(box.right, `${placement} sağ kenar`).toBeLessThanOrEqual(viewport.width + 1);
    }
  });

  test('popover açılınca odak içeri girer, Esc döndürür, dışarı Tab kapatır', async ({ page }) => {
    await ready(page, '/_design/overlays');
    const trigger = page.locator('[aria-controls="sg-popover"]');
    await trigger.focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('#sg-popover')).toBeVisible();
    await expect.poll(() => page.evaluate(() => Boolean(document.activeElement.closest('#sg-popover')))).toBe(true);
    await page.keyboard.press('Escape');
    await expect(trigger).toBeFocused();
    await page.keyboard.press('Enter');

    for (let step = 0; step < 8; step += 1) {
      await page.keyboard.press('Tab');
    }

    await expect(page.locator('#sg-popover')).toBeHidden();
  });
});

test.describe('sabit onay bandı', () => {
  const addBand = async (page) => {
    await mount(page, '<section class="ui-consent" x-data="consentBanner" data-cookie="wp3_consent" aria-label="Çerez" hidden><p>Siteyi çalıştırmak için gerekli çerezleri kullanırız; diğer çerezler yalnızca onayınızla etkinleşir.</p><div class="ui-consent-actions"><button type="button" data-consent="granted">Kabul Et</button><button type="button" data-consent="denied">Reddet</button></div></section>');
    await page.evaluate(() => document.body.append(document.querySelector('#wp3-host .ui-consent')));
    await expect(page.locator('body > .ui-consent')).toBeVisible();
  };

  test('375x700: ileri ve geri Tab ile odaklanan öğe bandın altında kalmaz', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.setViewportSize({ width: 375, height: 700 });
    await ready(page, '/');
    await addBand(page);
    const covered = () => page.evaluate(() => {
      const active = document.activeElement;
      if (!active || active === document.body || active.closest('.ui-consent, .ui-tabbar, .ui-header')) return null;
      const box = active.getBoundingClientRect();
      const band = document.querySelector('body > .ui-consent').getBoundingClientRect();
      return box.top >= band.top - 1 && box.left < band.right && box.right > band.left ? active.outerHTML.slice(0, 80) : null;
    });
    const hidden = [];

    for (const chord of ['Tab', 'Shift+Tab']) {
      for (let step = 0; step < 45; step += 1) {
        await page.keyboard.press(chord);
        const found = await covered();
        if (found) hidden.push(found);
      }
    }

    expect(hidden).toEqual([]);
  });

  test('320x256: bant akışta durur, sayfa kullanılabilir', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 256 });
    await ready(page, '/');
    await addBand(page);
    await expect(page.locator('body > .ui-consent')).toHaveCSS('position', 'static');
    expect(await overflow(page)).toBeLessThanOrEqual(1);
  });
});

test.describe('dil önerisi', () => {
  test('ilk boyamadan önce görünür: düzen kayması yok', async ({ page, context, baseURL }) => {
    await context.addCookies([{ name: 'site_locale', value: 'de', url: baseURL }]);
    await page.addInitScript(() => {
      window.shifts = [];
      new PerformanceObserver((list) => list.getEntries().forEach((entry) => window.shifts.push({
        value: entry.value,
        sources: (entry.sources ?? []).map((source) => source.node?.className ?? ''),
      }))).observe({ type: 'layout-shift', buffered: true });
    });
    await page.route('**/*.js', async (route) => {
      // Ertelenmiş modül betiği geciktirilir: bant sonradan belirseydi kayma ölçülürdü.
      if (route.request().url().includes('/build/')) await new Promise((resolve) => setTimeout(resolve, 800));
      await route.continue();
    });
    await ready(page, '/');
    await expect(page.locator('.ui-lang-suggest')).toBeVisible();
    await page.waitForTimeout(500);
    const total = await page.evaluate(() => window.shifts.reduce((sum, entry) => sum + entry.value, 0));
    expect(total).toBeLessThan(0.005);
  });
});

test.describe('alt bilgi ve arama', () => {
  test('iletişim bağlantılarının alanları örtüşmez; 360 px yasal bağlantılarda yetim öğe yok', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await ready(page, '/');
    await page.locator('.ui-footer-contact').scrollIntoViewIfNeeded();
    const overlap = await page.$$eval('.ui-footer-contact .ui-link', (links) => links.some((link, index) => {
      if (index === 0) return false;
      const box = links[index - 1].getBoundingClientRect();
      const below = document.elementFromPoint(box.left + 4, box.bottom - 1);
      return below !== links[index - 1] && !links[index - 1].contains(below);
    }));
    expect(overlap).toBe(false);

    await page.setViewportSize({ width: 360, height: 800 });
    // Hiçbir satırda yetim öğe kalmaz: iki sütunda her satır doludur, tek sayıda bağlantı tek sütuna geçer.
    const rows = () => page.$$eval('.ui-footer-legal > li:not([hidden])', (items) => {
      const byTop = new Map();
      for (const item of items) {
        const top = Math.round(item.getBoundingClientRect().top);
        byTop.set(top, (byTop.get(top) ?? 0) + 1);
      }
      return [...byTop.values()];
    });
    const even = await rows();
    expect(new Set(even)).toEqual(new Set([even[0]]));
    expect(even[0]).toBeLessThanOrEqual(2);
    await page.$eval('.ui-footer-legal', (list) => list.append(list.firstElementChild.cloneNode(true)));
    expect(new Set(await rows())).toEqual(new Set([1]));
  });

  test('DE 360: arama sonuçlarında kırpılma ve bağlantı ayrımı ihlali yok', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 800 });
    await ready(page, '/de/search/?q=erp');
    expect(await overflow(page)).toBeLessThanOrEqual(1);
    const clipped = await page.$$eval('.site-search-result *', (nodes) => nodes
      .filter((node) => getComputedStyle(node).overflow !== 'visible' && node.scrollWidth > node.clientWidth + 1).length);
    expect(clipped).toBe(0);
    const result = await new AxeBuilder({ page }).withRules(['link-in-text-block']).analyze();
    expect(result.violations).toEqual([]);
  });
});
