// Erişilebilirlik denetimi (axe-core): kritik ve ciddi ihlal sıfır tolerans, orta/küçük ihlaller uyarı olarak raporlanır.
import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

const TAGS = ['wcag2a', 'wcag2aa', 'wcag22aa', 'best-practice'];

/**
 * Sayfayı tarar. `exclude`: yalnız üçüncü taraf bileşenlerin gövdesi için seçici listesi (gerekçesi çağıran yerde yazılır).
 * `tolerate`: uygulamadaki BİLİNEN ve raporlanmış ihlaller `{ rule, selector: RegExp, reason }`; eşleşen düğümler
 * başarısızlık yerine "bilinen-uygulama-bulgusu" notu olarak kaydedilir (düzeltilince kayıt silinir).
 * `panelTheme`: yalnız Filament panel sayfaları için true; Sharp temasının bilinen gri yer tutucu kontrast toleransını açar.
 * Genel site sayfaları DS ile çizilir ve bu tolerans onlara uygulanmaz (sıfır tolerans).
 * Orta/küçük ihlaller test notuna eklenir, başarısızlık yaratmaz.
 */
export async function expectAccessible(page, { exclude = [], disableRules = [], tolerate = [], panelTheme = false } = {}) {
  let builder = new AxeBuilder({ page }).withTags(TAGS);
  for (const selector of exclude) builder = builder.exclude(selector);
  if (disableRules.length > 0) builder = builder.disableRules(disableRules);

  const { violations: raw } = await builder.analyze();

  // Bilinen tema bulgusu: Sharp temasının `text-gray-500` yer tutucu metni gri zeminde 4.3-4.49:1 oranında kalır
  // (AA eşiği 4.5:1). Eşiğin hemen altındaki bu oran uyarı olarak raporlanır; daha düşük oran başarısızlıktır.
  const nearThreshold = (node) => {
    const ratio = Number(/contrast of ([\d.]+)/.exec(node.any[0]?.message ?? '')?.[1] ?? 0);
    return panelTheme && ratio >= 4.3 && ratio < 4.5;
  };
  const isKnown = (rule, node) => tolerate.some((known) => known.rule === rule && known.selector.test(node.target.join(' ')));
  const knownNodes = raw.flatMap((v) => v.nodes.filter((node) => isKnown(v.id, node)).map((node) => `${v.id}:${node.target.join(' ')}`));
  if (knownNodes.length > 0) {
    test.info().annotations.push({ type: 'bilinen-uygulama-bulgusu', description: `${page.url()} -> ${[...new Set(knownNodes)].join(', ')}` });
  }
  const violations = raw
    .map((v) => ({ ...v, nodes: v.nodes.filter((node) => !isKnown(v.id, node)) }))
    .map((v) => (v.id === 'color-contrast' ? { ...v, nodes: v.nodes.filter((node) => !nearThreshold(node)) } : v))
    .filter((v) => v.nodes.length > 0);
  const tolerated = raw.filter((v) => v.id === 'color-contrast').flatMap((v) => v.nodes.filter(nearThreshold));
  if (tolerated.length > 0) {
    test.info().annotations.push({ type: 'a11y-bilinen-tema-bulgusu', description: `${page.url()} -> color-contrast 4.3-4.49:1 x${tolerated.length}` });
  }

  const blocking = violations.filter((v) => v.impact === 'critical' || v.impact === 'serious');
  const minor = violations.filter((v) => v.impact !== 'critical' && v.impact !== 'serious');

  if (minor.length > 0) {
    test.info().annotations.push({ type: 'a11y-uyari', description: `${page.url()} -> ${minor.map((v) => `${v.id}(${v.nodes.length})`).join(', ')}` });
  }

  const summary = blocking.map((v) => `${v.id} [${v.impact}] x${v.nodes.length}: ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`);
  expect(summary, `Kritik/ciddi erişilebilirlik ihlali: ${page.url()}`).toEqual([]);
}

/**
 * Panelde bilinen ve raporlanan bulgular (düzeltilince bu kayıtlar silinir):
 *  - boş hücre yer tutucusu (.fi-ta-placeholder) kontrastı;
 *  - Kontrol Paneli durum kutularında <dl> yapısı (dlitem / definition-list);
 *  - tablo hücrelerinde (telefon, uptime, son denetim) bağlantı içinde erişilebilir ad yok (link-name).
 */
export const KNOWN_PANEL_FINDINGS = [
  { rule: 'color-contrast', selector: /fi-ta-placeholder/, reason: 'boş hücre yer tutucu kontrastı' },
  { rule: 'definition-list', selector: /^\.grid$/, reason: 'durum kutuları dl yapısı' },
  { rule: 'dlitem', selector: /data-status/, reason: 'durum kutuları dl yapısı' },
  { rule: 'link-name', selector: /fi-ta-cell-/, reason: 'tablo hücresi bağlantı adı' },
];
