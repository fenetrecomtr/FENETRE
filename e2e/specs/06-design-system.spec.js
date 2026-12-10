// Tasarım sistemi tarayıcı kapısı: katalog ve temel genel sayfalarda axe, ölçek kanıtı, örnek başına görsel referans, ARIA
// ağacı, APG klavye davranışları, JS'siz / zorlanmış renk / az hareket koşuları, açık katmanlar, tıklama alanları, odak
// örtülmesi, canlı onay bandı ve dar ekranda uzun sözcükler.
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';
import { expect, test, watchErrors } from '../support/fixtures.js';
import { artisan } from '../support/artisan.js';
import { PROJECT_ROOT } from '../support/env.js';
import { expectAccessible } from '../support/a11y.js';

const PAGES = ['', 'tokens', 'primitives', 'data', 'navigation', 'overlays', 'layout', 'sections', 'scale', 'components', 'guidelines'];
const SPECIMEN_PAGES = ['tokens', 'primitives', 'data', 'navigation', 'overlays', 'layout', 'sections', 'scale'];
const COMPONENT_PAGES = ['button', 'input', 'tabs', 'dialog', 'select-menu', 'table', 'section-hero-product'];
const PUBLIC_PAGES = ['/', '/iletisim/', '/blog/', '/search/', '/support', '/giris/'];
const LOCALES = ['tr', 'en', 'de', 'fr', 'nl'];
const AXE_TAGS = ['wcag2a', 'wcag2aa', 'wcag22aa', 'best-practice'];
const WIDTHS = [[1280, 900], [375, 740], [320, 640]];

/** Görsel referanslar tek sabit ortamda üretilir; yazı çizimi platforma bağlıdır. */
const SNAPSHOT_PLATFORM = 'darwin';

const design = (name, query = '') => `/_design${name === '' ? '' : `/${name}`}${query}`;

async function open(page, url) {
  expect((await page.goto(url, { waitUntil: 'networkidle' }))?.status(), url).toBe(200);
  await page.evaluate(() => document.fonts.ready);
}

const overflow = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

/** Katalogda hiçbir axe ihlali (etkisi ne olursa olsun) kabul edilmez. */
async function expectNoViolations(page, label, include) {
  let builder = new AxeBuilder({ page }).withTags(AXE_TAGS);
  if (include) builder = builder.include(include);
  const { violations } = await builder.analyze();
  const summary = violations.map((violation) => `${violation.id} [${violation.impact}] x${violation.nodes.length}: ${violation.nodes.slice(0, 3).map((node) => node.target.join(' ')).join(' | ')}`);
  expect(summary, label).toEqual([]);
}

/** Specimen kimlikleri sayfa kaynağından okunur: yeni örnek kendiliğinden görsel referansa girer. */
function specimenIds(name) {
  const source = fs.readFileSync(path.join(PROJECT_ROOT, 'resources', 'views', 'ds', 'styleguide', `${name}.blade.php`), 'utf8');
  return [...source.matchAll(/<x-ui\.styleguide\.specimen id="([^"]+)"/g)].map((match) => match[1]);
}

test.describe('erişilebilirlik: katalog', () => {
  for (const [width, height] of WIDTHS) {
    test(`tüm katalog sayfaları sıfır axe ihlali ve taşmasız: ${width}`, async ({ page }) => {
      test.setTimeout(240_000);
      await page.setViewportSize({ width, height });
      await page.emulateMedia({ reducedMotion: 'reduce' });
      const errors = watchErrors(page);

      for (const name of PAGES) {
        await open(page, design(name));
        await expectNoViolations(page, `${design(name)} @${width}`);
        expect(await overflow(page), `${design(name)} @${width} taşma`).toBeLessThanOrEqual(0);
      }

      errors.assertClean();
    });
  }

  test('bileşen sayfaları sıfır axe ihlali', async ({ page }) => {
    test.setTimeout(180_000);
    await page.emulateMedia({ reducedMotion: 'reduce' });

    for (const name of COMPONENT_PAGES) {
      await open(page, design(`components/${name}`));
      await expectNoViolations(page, name);
    }
  });

  test('beş dil örneklemi sıfır axe ihlali', async ({ page }) => {
    test.setTimeout(240_000);
    await page.setViewportSize({ width: 375, height: 740 });
    await page.emulateMedia({ reducedMotion: 'reduce' });

    for (const locale of LOCALES) {
      for (const name of ['primitives', 'sections', 'components']) {
        await open(page, design(name, `?lang=${locale}`));
        await expectNoViolations(page, `${name} ${locale}`);
        expect(await overflow(page), `${name} ${locale} taşma`).toBeLessThanOrEqual(0);
      }
    }
  });
});

test.describe('erişilebilirlik: temel genel sayfalar', () => {
  for (const [width, height] of WIDTHS) {
    test(`kritik ve ciddi ihlal yok, yatay taşma yok: ${width}`, async ({ page }) => {
      test.setTimeout(180_000);
      await page.setViewportSize({ width, height });
      await page.emulateMedia({ reducedMotion: 'reduce' });

      for (const url of PUBLIC_PAGES) {
        await open(page, url);
        await expectAccessible(page);
        expect(await overflow(page), `${url} @${width}`).toBeLessThanOrEqual(0);
      }
    });
  }

  test('beş dilde ana sayfa', async ({ page }) => {
    for (const locale of LOCALES) {
      await open(page, locale === 'tr' ? '/' : `/${locale}/`);
      await expectAccessible(page);
    }
  });
});

test.describe('ölçek kanıtı', () => {
  for (const width of [360, 1440, 3840]) {
    test(`her ölçüm geçer: ${width}`, async ({ page }) => {
      await page.setViewportSize({ width, height: 900 });
      await open(page, design('scale'));
      const summary = page.locator('[data-sg-summary]');
      await expect(summary).toContainText(/\d+ \/ \d+/);
      const [, passed, total] = (await summary.innerText()).match(/(\d+) \/ (\d+)/);
      expect(Number(total)).toBeGreaterThan(15);
      expect(passed).toBe(total);
    });
  }
});

test.describe('görsel referans: her örnek', () => {
  test.skip(process.platform !== SNAPSHOT_PLATFORM, 'Görsel referanslar sabit ortamda üretilir.');
  test.use({ bypassCSP: true, viewport: { width: 1280, height: 900 }, deviceScaleFactor: 1 });

  for (const name of SPECIMEN_PAGES) {
    test(`${name}`, async ({ page }) => {
      test.setTimeout(240_000);
      await page.emulateMedia({ reducedMotion: 'reduce' });
      await open(page, design(name));
      // Yapışkan çubuklar örneğin üstüne binmesin; bütün görseller referanstan önce yüklenmiş olsun.
      await page.addStyleTag({ content: '.ui-header { position: static !important; } .sg-aside, .ui-skip-link { visibility: hidden !important; }' });
      await page.evaluate(async () => {
        const images = [...document.images];
        images.forEach((image) => { image.loading = 'eager'; });
        await Promise.all(images.map((image) => image.decode().catch(() => {})));
      });
      await page.waitForTimeout(400);

      const ids = specimenIds(name);
      expect(ids.length).toBeGreaterThan(0);

      for (const id of ids) {
        // Ölçek sayfasının ilk örneği tarayıcı penceresini anlatır; değeri ölçümle değişir, referansı yoktur.
        if (name === 'scale' && id === 'viewport') continue;
        const stage = page.locator(`[id="${id}"].sg-specimen > .sg-stage`);
        await expect.soft(stage, `${name}/${id}`).toHaveScreenshot(`${name}-${id}.png`, {
          animations: 'disabled', caret: 'hide', scale: 'css', threshold: 0.02, maxDiffPixels: 40, maxDiffPixelRatio: 0.002,
        });
      }
    });
  }
});

test.describe('ARIA ağacı', () => {
  test('üst çubuk ve geniş menü', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await open(page, design('navigation', '?lang=en'));
    const header = page.locator('#header .sg-demo-header .ui-header').first();
    await header.locator('.ui-header-list .ui-nav-disclosure[data-kind="mega"] > summary').click();
    await expect(header).toMatchAriaSnapshot({ name: 'header-mega.aria.yml' });
  });

  test('sekmeler', async ({ page }) => {
    await open(page, design('data', '?lang=en'));
    await expect(page.locator('#tabs .ui-tabs').first()).toMatchAriaSnapshot({ name: 'tabs.aria.yml' });
  });

  test('diyalog', async ({ page }) => {
    await open(page, design('overlays', '?lang=en'));
    await page.locator('#dialog [commandfor="sg-dialog"], #dialog [data-ui-dialog-open="sg-dialog"], #dialog [aria-controls="sg-dialog"]').first().click();
    await expect(page.locator('dialog#sg-dialog')).toMatchAriaSnapshot({ name: 'dialog.aria.yml' });
  });

  test('seçim listesi', async ({ page }) => {
    await open(page, design('overlays', '?lang=en'));
    const select = page.locator('#selects .ui-select-menu').first();
    await select.getByRole('combobox').click();
    await expect(select).toMatchAriaSnapshot({ name: 'select-menu.aria.yml' });
  });

  test('sayfalama', async ({ page }) => {
    await open(page, design('data', '?lang=en'));
    await expect(page.locator('#pagination .ui-pagination').first()).toMatchAriaSnapshot({ name: 'pagination.aria.yml' });
  });
});

test.describe('APG klavye davranışı', () => {
  test.beforeEach(async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.emulateMedia({ reducedMotion: 'reduce' });
  });

  test('menü düğmesi: açılış ilk öğeye, oklar döner, Home/End, Esc düğmeye döner', async ({ page }) => {
    await open(page, design('overlays'));
    const trigger = page.locator('#sg-menu-trigger');
    const items = page.locator('#sg-menu [role="menuitem"]:not([aria-disabled="true"])');
    await trigger.focus();
    await page.keyboard.press('ArrowDown');
    await expect(page.locator('#sg-menu')).toBeVisible();
    await expect(items.first()).toBeFocused();
    await page.keyboard.press('ArrowUp');
    await expect(items.last()).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(items.first()).toBeFocused();
    await page.keyboard.press('End');
    await expect(items.last()).toBeFocused();
    await page.keyboard.press('Home');
    await expect(items.first()).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(page.locator('#sg-menu')).toBeHidden();
    await expect(trigger).toBeFocused();
  });

  test('aranabilir seçim listesi: ok açar ve aramaya odaklanır, yazınca süzer, Enter seçer, Esc düğmeye döner', async ({ page }) => {
    await open(page, design('overlays'));
    const trigger = page.locator('#sg-combobox-trigger');
    const search = page.locator('input[role="combobox"][aria-controls="sg-combobox-list"]');
    const options = page.locator('#sg-combobox-list [role="option"]:visible');
    await trigger.focus();
    await page.keyboard.press('ArrowDown');
    await expect(search).toBeFocused();
    await expect(search).toHaveAttribute('aria-expanded', 'true');
    const total = await options.count();
    const label = (await options.nth(1).innerText()).trim();
    await search.fill(label);
    await expect(options).toHaveCount(1);
    expect(total).toBeGreaterThan(1);
    const active = await search.getAttribute('aria-activedescendant');
    expect(active).toBeTruthy();
    await page.keyboard.press('Enter');
    await expect(search).toBeHidden();
    await expect(trigger).toBeFocused();
    await expect(trigger).toContainText(label);
    await page.keyboard.press('ArrowDown');
    await expect(search).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(search).toBeHidden();
    await expect(trigger).toBeFocused();
  });

  test('sekmeler: oklar seçimi taşır, Home/End uçlara gider, panel eşleşir', async ({ page }) => {
    await open(page, design('data'));
    const tabs = page.locator('#tabs .ui-tabs').first().getByRole('tab');
    const count = await tabs.count();
    const selected = async (index) => {
      await expect(tabs.nth(index)).toBeFocused();
      await expect(tabs.nth(index)).toHaveAttribute('aria-selected', 'true');
      await expect(page.locator(`[id="${await tabs.nth(index).getAttribute('aria-controls')}"]`)).toBeVisible();
    };
    await tabs.first().focus();
    await page.keyboard.press('ArrowRight');
    await selected(1);
    await page.keyboard.press('End');
    await selected(count - 1);
    await page.keyboard.press('ArrowRight');
    await selected(0);
    await page.keyboard.press('ArrowLeft');
    await selected(count - 1);
    await page.keyboard.press('Home');
    await selected(0);
  });

  test('diyalog: odak içeride döner, Esc kapatır ve açan düğmeye döner', async ({ page }) => {
    await open(page, design('overlays'));
    const opener = page.locator('#dialog .sg-stage button').first();
    await opener.focus();
    await page.keyboard.press('Enter');
    const dialog = page.locator('dialog#sg-dialog');
    await expect(dialog).toBeVisible();
    for (let step = 0; step < 8; step += 1) {
      await page.keyboard.press('Tab');
      expect(await page.evaluate(() => document.activeElement === document.body || document.activeElement.closest('dialog#sg-dialog') !== null)).toBe(true);
    }
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(opener).toBeFocused();
  });

  test('komut paleti: Ctrl+K açar, oklar etkin sonucu taşır, Esc odağı döndürür', async ({ page }) => {
    await open(page, design('overlays'));
    const origin = page.locator('#dialog .sg-stage button').first();
    await origin.focus();
    await page.keyboard.press('Control+k');
    const palette = page.locator('dialog.ui-command').first();
    await expect(palette).toBeVisible();
    const input = palette.locator('input').first();
    await expect(input).toBeFocused();
    await input.fill('a');
    await expect(palette.getByRole('option').nth(1)).toBeVisible();
    await page.keyboard.press('ArrowDown');
    const first = await input.getAttribute('aria-activedescendant');
    await page.keyboard.press('ArrowDown');
    expect(await input.getAttribute('aria-activedescendant')).not.toBe(first);
    await page.keyboard.press('Escape');
    await expect(palette).toBeHidden();
    await expect(origin).toBeFocused();
  });
});

test.describe('katalog davranışı', () => {
  test('arama JavaScript ile yazarken süzer', async ({ page }) => {
    await open(page, design('components', '?lang=en'));
    const visible = page.locator('[data-sg-item]:visible');
    const total = await visible.count();
    await page.locator('[data-sg-search] input[name="q"]').fill('pagination');
    await expect(visible).toHaveCount(1);
    await page.locator('[data-sg-search] input[name="q"]').fill('');
    await expect(visible).toHaveCount(total);
  });

  test('durum matrisi hover ve odak görünümünü gerçek kurallardan çizer', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await open(page, design('components/button'));
    const control = (state) => page.locator(`[data-sg-state="${state}"] .ui-button`).first();
    const paint = (locator) => locator.evaluate((element) => {
      const style = getComputedStyle(element);
      return `${style.backgroundColor}|${style.outlineStyle}|${style.outlineColor}|${style.boxShadow}`;
    });
    const resting = await paint(control('default'));
    await expect.poll(() => paint(control('hover'))).not.toBe(resting);
    await expect.poll(() => paint(control('focus'))).not.toBe(resting);
    await expect(control('disabled')).toBeDisabled();
  });

  test('her section önizlemesi 360 pikselde taşmaz', async ({ page }) => {
    test.setTimeout(180_000);
    await page.setViewportSize({ width: 360, height: 780 });

    for (const id of specimenIds('sections')) {
      await open(page, design(`preview/${id}`));
      expect(await overflow(page), id).toBeLessThanOrEqual(0);
    }
  });

  for (const locale of ['de', 'nl']) {
    test(`320 pikselde uzun sözcükler taşmaz: ${locale}`, async ({ page }) => {
      await page.setViewportSize({ width: 320, height: 640 });
      await open(page, design('fixtures/long-words', `?lang=${locale}`));
      expect(await overflow(page)).toBeLessThanOrEqual(0);
      const outside = await page.evaluate(() => [...document.querySelectorAll('[data-sg-long-words] *')]
        // Süs katmanları (aria-hidden: ışık şeritleri vb.) kendi kabında kırpılır; okunan içerik değildir.
        .filter((element) => element.checkVisibility() && !element.closest('.ui-table, .ui-tabs-list, [tabindex="0"], [aria-hidden="true"]'))
        .filter((element) => element.getBoundingClientRect().right > document.documentElement.clientWidth + 1)
        .map((element) => element.outerHTML.slice(0, 80)));
      expect(outside).toEqual([]);
    });
  }

  test('düğme, rozet ve çiplerde sözcük ortadan bölünmez', async ({ page }) => {
    test.setTimeout(240_000);
    const broken = [];

    for (const width of [1280, 360]) {
      await page.setViewportSize({ width, height: 800 });

      for (const name of ['primitives', 'data', 'overlays', 'sections']) {
        for (const locale of ['tr', 'de', 'nl']) {
          await open(page, design(name, `?lang=${locale}`));
          const found = await page.evaluate(() => {
            const words = [];
            for (const control of document.querySelectorAll('.ui-button, .ui-badge, .ui-chip')) {
              if (!control.checkVisibility({ visibilityProperty: true })) continue;
              const walker = document.createTreeWalker(control, NodeFilter.SHOW_TEXT);
              for (let node = walker.nextNode(); node; node = walker.nextNode()) {
                if (node.parentElement.closest('.ui-sr-only')) continue;
                for (const match of node.data.matchAll(/[\p{L}\p{N}]{2,}/gu)) {
                  const range = document.createRange();
                  range.setStart(node, match.index);
                  range.setEnd(node, match.index + match[0].length);
                  const lines = new Set([...range.getClientRects()].filter((box) => box.width > 1).map((box) => Math.round(box.top)));
                  if (lines.size > 1) words.push(match[0]);
                }
              }
            }
            return words;
          });
          broken.push(...found.map((word) => `${width} ${name} ${locale}: ${word}`));
        }
      }
    }

    expect(broken).toEqual([]);
  });
});

test.describe('JavaScript kapalı', () => {
  test.use({ javaScriptEnabled: false });

  test('katalog araması sunucuda süzer; sekme, akordeon ve açılır alan yerel çalışır', async ({ page }) => {
    await page.goto(design('components', '?lang=en'));
    await page.locator('[data-sg-search] input[name="q"]').fill('pagination');
    await page.locator('[data-sg-search] button[type="submit"]').click();
    await expect(page).toHaveURL(/q=pagination/);
    await expect(page.locator('[data-sg-item]:visible')).toHaveCount(1);

    await page.goto(design('data'));
    const tabs = page.locator('#tabs .ui-tabs').first();
    const radios = tabs.locator('input[type="radio"]');
    await tabs.locator(`label[for="${await radios.nth(1).getAttribute('id')}"]`).click();
    await expect(radios.nth(1)).toBeChecked();

    const item = page.locator('#accordion details').nth(1);
    await item.locator('summary').click();
    await expect(item).toHaveJSProperty('open', true);
  });

  test('örnek kodu ve özellik tablosu açılır', async ({ page }) => {
    await page.goto(design('data'));
    const details = page.locator('#pagination .sg-details');
    expect(await details.count()).toBeGreaterThanOrEqual(2);
    await details.last().locator('summary').click();
    await expect(details.last().locator('pre')).toBeVisible();
  });
});

test.describe('zorlanmış renk ve az hareket', () => {
  test('zorlanmış renk kipinde odak halkası ve denetim sınırları görünür, axe temiz', async ({ page }) => {
    await page.emulateMedia({ forcedColors: 'active', reducedMotion: 'reduce' });
    await open(page, design('primitives'));

    await page.locator('#buttons .sg-stage .ui-button').first().focus();
    await page.keyboard.press('Tab');
    const ring = await page.evaluate(() => {
      const style = getComputedStyle(document.activeElement);
      return { style: style.outlineStyle, width: parseFloat(style.outlineWidth) };
    });
    expect(ring.style).not.toBe('none');
    expect(ring.width).toBeGreaterThanOrEqual(1);

    for (const selector of ['#buttons .ui-button', '#fields .ui-input']) {
      const border = await page.locator(selector).first().evaluate((element) => {
        const style = getComputedStyle(element);
        return { style: style.borderTopStyle, width: parseFloat(style.borderTopWidth) };
      });
      expect(border.style, selector).not.toBe('none');
      expect(border.width, selector).toBeGreaterThanOrEqual(1);
    }

    await expectNoViolations(page, 'forced colors');
  });

  test('az harekette sürekli animasyon çalışmaz', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await open(page, design('sections'));
    const moving = await page.evaluate(() => document.getAnimations()
      .filter((animation) => animation.playState === 'running' && animation.effect.getComputedTiming().activeDuration > 1000)
      .map((animation) => animation.animationName ?? 'transition'));
    expect(moving).toEqual([]);
  });
});

test.describe('açık katmanlar', () => {
  const layers = [
    { name: 'diyalog', url: design('overlays'), act: (page) => page.locator('#dialog .sg-stage button').first().click(), target: 'dialog#sg-dialog' },
    { name: 'çekmece', url: design('overlays'), act: (page) => page.locator('#sheet .sg-stage button').first().click(), target: 'dialog.ui-sheet[open]' },
    { name: 'menü', url: design('overlays'), act: (page) => page.locator('#sg-menu-trigger').click(), target: '#sg-menu' },
    { name: 'açılır panel', url: design('overlays'), act: (page) => page.locator('#popover .sg-stage button').first().click(), target: '#popover [popover]:popover-open' },
    { name: 'seçim listesi', url: design('overlays'), act: (page) => page.locator('#selects .ui-select-menu [role="combobox"]').first().click(), target: '#selects [role="listbox"]:visible' },
    { name: 'komut paleti', url: design('overlays'), act: (page) => page.keyboard.press('Control+k'), target: 'dialog.ui-command[open]' },
  ];

  for (const [width, height] of [[1280, 900], [320, 256]]) {
    for (const layer of layers) {
      test(`${layer.name} açıkken axe temiz ve görüntü içinde: ${width}x${height}`, async ({ page }) => {
        await page.setViewportSize({ width, height });
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await open(page, layer.url);
        await layer.act(page);
        const target = page.locator(layer.target).first();
        await expect(target).toBeVisible();
        await expectNoViolations(page, `${layer.name} @${width}`, layer.target.replace(':visible', ''));
        const box = await target.boundingBox();
        expect(box.x).toBeGreaterThanOrEqual(-1);
        expect(box.x + box.width).toBeLessThanOrEqual(width + 1);
      });
    }
  }

  test('ipucu üzerine gelince açılır ve odak başka yerdeyken Esc ile kapanır', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await open(page, design('overlays'));
    const tooltip = page.locator('#tooltip .ui-tooltip').first();
    const content = tooltip.locator('[role="tooltip"]');
    await tooltip.hover();
    await expect(content).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(content).toBeHidden();
  });

  test('diyalog içindeki ipucunda ilk Esc ipucunu, ikinci Esc diyaloğu kapatır', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await open(page, design('overlays'));
    const markup = (await (await page.request.get(design('overlays'))).text()).match(/<span class="ui-tooltip"[\s\S]*?role="tooltip"[\s\S]*?<\/span>\s*<\/span>/)[0];
    await page.locator('#dialog .sg-stage button').first().click();
    await page.evaluate((html) => {
      const host = document.createElement('div');
      host.id = 'sg-hint-host';
      host.innerHTML = html.replace(/(id|aria-describedby)="([^"]+)"/g, '$1="$2-inside"');
      document.querySelector('dialog#sg-dialog').append(host);
    }, markup);
    const trigger = page.locator('#sg-hint-host :is(button, a)').first();
    const content = page.locator('#sg-hint-host [role="tooltip"]');
    await trigger.focus();
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Tab');
    await expect(content).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(content).toBeHidden();
    await expect(page.locator('dialog#sg-dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('dialog#sg-dialog')).toBeHidden();
  });
});

test.describe('tıklama alanları', () => {
  for (const [width, height] of [[1280, 900], [375, 740]]) {
    test(`her denetimin köşeleri kendisine tıklar: ${width}`, async ({ page }) => {
      test.setTimeout(240_000);
      await page.setViewportSize({ width, height });
      await page.emulateMedia({ reducedMotion: 'reduce' });
      const stolen = [];

      for (const url of [design('primitives'), design('data'), '/', '/iletisim/']) {
        await open(page, url);
        const found = await page.evaluate(async () => {
          const misses = [];
          const controls = [...document.querySelectorAll('main :is(button, a[href], summary, select, textarea, input:not([type="hidden"]))')];
          for (const control of controls) {
            if (!control.checkVisibility({ visibilityProperty: true, opacityProperty: true }) || control.disabled) continue;
            // Bot tuzağı alanı bilinçli olarak görünüm dışındadır.
            if (control.matches('input[tabindex="-1"]')) continue;
            // Satıra sığmayıp bölünen satır içi bağlantının kutusu dikdörtgen değildir.
            if (control.getClientRects().length > 1) continue;
            control.scrollIntoView({ block: 'center', inline: 'center', behavior: 'instant' });
            await new Promise((done) => requestAnimationFrame(done));
            const box = control.getBoundingClientRect();
            if (box.width < 8 || box.height < 8) continue;
            // Köşe, denetimin ya da kenarına yaslandığı kabın yuvarlaklığıyla kırpılır; ölçüm eğrinin içinden yapılır.
            let radius = parseFloat(getComputedStyle(control).borderTopLeftRadius) || 0;
            for (let holder = control.parentElement, depth = 0; holder && depth < 2; holder = holder.parentElement, depth += 1) {
              const outer = holder.getBoundingClientRect();
              if (Math.abs(outer.left - box.left) <= 3 || Math.abs(outer.right - box.right) <= 3) radius = Math.max(radius, parseFloat(getComputedStyle(holder).borderTopLeftRadius) || 0);
            }
            const inset = Math.min(radius, box.height / 2, box.width / 2) * 0.3 + 1.5;
            for (const [x, y] of [[box.left + inset, box.top + inset], [box.right - inset, box.top + inset], [box.left + inset, box.bottom - inset], [box.right - inset, box.bottom - inset]]) {
              if (x < 0 || y < 0 || x > innerWidth || y > innerHeight) continue;
              // Kendi kaydırma alanında kırpılan köşe tıklanamaz; örtülme sayılmaz.
              const clip = control.parentElement.closest('.ui-table, .ui-tabs-list, .sg-frame-scroll, .sg-demo-appshell, [data-section] ol, [data-section] ul');
              if (clip) {
                const area = clip.getBoundingClientRect();
                if (x < area.left || x > area.right || y < area.top || y > area.bottom) continue;
              }
              const hit = document.elementFromPoint(x, y);
              const own = hit && (control.contains(hit) || hit.closest('label')?.control === control || (control.labels && [...control.labels].some((label) => label.contains(hit))));
              // Girdi grubunun ikon/ek öğesi girdinin üstünde bilinçli durur.
              if (!own && !(hit && control.matches('input, select, textarea') && hit.closest('.ui-input-group, .ui-select, .ui-choice')?.contains(control))) {
                misses.push(`${control.outerHTML.slice(0, 90)} <- ${hit ? hit.outerHTML.slice(0, 90) : 'yok'}`);
                break;
              }
            }
          }
          return misses;
        });
        stolen.push(...found.map((miss) => `${url}: ${miss}`));
      }

      expect(stolen).toEqual([]);
    });
  }
});

/** Odaktaki öğenin beş noktasından hiçbiri kendisine ulaşmıyorsa bütünüyle örtülmüştür (WCAG 2.4.11). */
const obscured = (page) => page.evaluate(async () => {
  await new Promise((done) => requestAnimationFrame(() => requestAnimationFrame(done)));
  const active = document.activeElement;
  if (!active || active === document.body || active.tagName === 'IFRAME') return null;
  if (!active.checkVisibility({ opacityProperty: true })) return null;
  const box = active.getBoundingClientRect();
  if (box.width < 4 || box.height < 4) return null;
  const points = [[0.5, 0.5], [0.1, 0.2], [0.9, 0.2], [0.1, 0.8], [0.9, 0.8]].map(([x, y]) => [box.left + box.width * x, box.top + box.height * y]);
  const reached = points.some(([x, y]) => {
    const hit = document.elementFromPoint(x, y);
    return hit && (active.contains(hit) || hit.contains(active) || [...(active.labels ?? [])].some((label) => label.contains(hit)));
  });
  return reached ? null : active.outerHTML.slice(0, 100);
});

async function walkFocus(page, steps) {
  const covered = [];
  for (const chord of ['Tab', 'Shift+Tab']) {
    for (let step = 0; step < steps; step += 1) {
      await page.keyboard.press(chord);
      const found = await obscured(page);
      if (found) covered.push(`${chord}: ${found}`);
    }
  }
  return covered;
}

test.describe('odak örtülmez', () => {
  for (const [url, width, height] of [['/', 1280, 600], ['/', 375, 640], ['/iletisim/', 375, 640], [design('navigation'), 1280, 600]]) {
    test(`ileri ve geri Tab: ${url} ${width}x${height}`, async ({ page }) => {
      test.setTimeout(180_000);
      await page.setViewportSize({ width, height });
      await page.emulateMedia({ reducedMotion: 'reduce' });
      await open(page, url);
      expect(await walkFocus(page, 60)).toEqual([]);
    });
  }
});

test.describe('canlı onay bandı', () => {
  const consentMode = (mode) => artisan(['tinker', '--execute', `$settings = app(App\\Site\\Settings\\SiteSettings::class); $settings->consent_mode = '${mode}'; $settings->save();`]);

  test.beforeAll(() => consentMode('banner'));
  test.afterAll(() => consentMode('off'));

  test('bant görünür, erişilebilir, odağı örtmez; karar çerezle kalıcıdır', async ({ page, context }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 375, height: 640 });
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await open(page, '/');
    const band = page.locator('.ui-consent');
    await expect(band).toBeVisible();
    await expectAccessible(page);
    expect(await overflow(page)).toBeLessThanOrEqual(0);
    expect((await walkFocus(page, 40)).filter((entry) => !entry.includes('data-consent'))).toEqual([]);

    const cookieName = await band.getAttribute('data-cookie');
    await band.locator('[data-consent="denied"]').click();
    await expect(band).toBeHidden();
    expect((await context.cookies()).find((cookie) => cookie.name === cookieName)?.value).toBe('denied');
    await page.reload({ waitUntil: 'networkidle' });
    await expect(band).toBeHidden();
  });
});
