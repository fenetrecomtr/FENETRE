// Kabul koşusu yapılandırması: ana e2e yapılandırmasını (örnek 1116, rol oturumları) yeniden kullanır;
// yalnız kabul senaryolarını seçer. Çalıştırma: npx playwright test -c e2e/acceptance/playwright.config.js
import { defineConfig } from '@playwright/test';
import base from '../../playwright.config.js';

export default defineConfig({
  ...base,
  testDir: '.',
  globalSetup: '../setup/global-setup.js',
  globalTeardown: '../setup/global-teardown.js',
  outputDir: '../results-acceptance',
  reporter: [['list']],
});
