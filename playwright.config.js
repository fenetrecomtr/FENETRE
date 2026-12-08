// Playwright uçtan uca yapılandırması. Özel test örneği 1116'da çalışır (ana sunucu 1113'e dokunulmaz);
// örnek, veritabanı, kukla sağlayıcı ve temizlik `e2e/setup/*` tarafından yönetilir.
import { defineConfig, devices } from '@playwright/test';

const PORT = 1116;

export default defineConfig({
  testDir: 'e2e/specs',
  outputDir: 'e2e/results',
  snapshotPathTemplate: 'e2e/snapshots/{testFileName}/{arg}-{projectName}{ext}',
  globalSetup: './e2e/setup/global-setup.js',
  globalTeardown: './e2e/setup/global-teardown.js',
  // Tek test veritabanı paylaşıldığı için senaryolar sıralı koşar; her senaryo kendi verisini benzersiz önekle kurar.
  fullyParallel: false,
  workers: 1,
  retries: 1,
  timeout: 90_000,
  expect: { timeout: 10_000, toHaveScreenshot: { maxDiffPixelRatio: 0.06, animations: 'disabled', caret: 'hide' } },
  updateSnapshots: 'missing',
  reporter: [['list'], ['html', { outputFolder: 'e2e/report', open: 'never', port: 9323 }]],
  use: {
    baseURL: `http://localhost:${PORT}`,
    locale: 'tr-TR',
    timezoneId: 'Europe/Istanbul',
    trace: 'retain-on-failure',
    video: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    { name: 'chromium-desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } }, grepInvert: /@mobile/ },
    { name: 'chromium-mobile', use: { ...devices['Pixel 7'] }, grep: /@mobile/ },
    // Motorlar arası duman koşusu: yalnız `@cross` etiketli senaryolar WebKit ve Firefox'ta da koşar.
    { name: 'webkit-smoke', use: { ...devices['Desktop Safari'], viewport: { width: 1280, height: 800 } }, grep: /@cross/ },
    { name: 'firefox-smoke', use: { ...devices['Desktop Firefox'], viewport: { width: 1280, height: 800 } }, grep: /@cross/ },
  ],
});
