// Uçtan uca ortam tanımı: portlar, yollar ve çalışma başına üretilen kimlik bilgileri.
// Hiçbir sır dosyaya yazılmaz kodda; parola ve anahtarlar her koşuda rastgele üretilir ve yalnız `.run/run.json` içinde durur.
import crypto from 'node:crypto';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const PROJECT_ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
export const RUN_DIR = path.join(PROJECT_ROOT, 'e2e', '.run');
export const AUTH_DIR = path.join(PROJECT_ROOT, 'e2e', '.auth');
export const RUN_FILE = path.join(RUN_DIR, 'run.json');

/** Laravel `storage` dizini ve imza anahtarları proje DIŞINDA tutulur (anahtar dizini proje kökünün dışında olmak zorundadır). */
export const STORAGE_DIR = path.join(os.tmpdir(), `${path.basename(PROJECT_ROOT)}-e2e`, 'storage');

/** Portlar `blueprints/w5-integration-map.md` §2 ile aynıdır; 1113 ana sunucudur ve asla kullanılmaz. */
export const PORTS = { app: 1116, captcha: 1117, puppet: 1115, report: 9323, main: 1113 };

export const BASE_URL = `http://localhost:${PORTS.app}`;
export const PUPPET_URL = `http://127.0.0.1:${PORTS.puppet}`;

/** Test veritabanı: görev ataması; geliştirme veritabanı ile asla aynı olamaz. */
export const TEST_DATABASE = process.env.E2E_DATABASE || `${readDotEnv().DB_TEST_DATABASE}_d`;

// Senaryolar panelin varsayılan adresinde (`/admin`) olduğunu varsayar: kurulum E2E veritabanını sıfırdan migrate eder,
// böylece panel adresi (ayar ve ayna dosyası veritabanı başınadır) her koşuda varsayılana döner.
export const ROLES = ['owner', 'admin', 'editor', 'support', 'viewer'];

/** `.env` dosyasını sözlüğe okur (yalnız bağlantı bilgisi için; değerler günlüğe yazılmaz). */
export function readDotEnv() {
  const file = path.join(PROJECT_ROOT, '.env');
  const out = {};
  if (!fs.existsSync(file)) return out;
  for (const line of fs.readFileSync(file, 'utf8').split('\n')) {
    const m = line.match(/^([A-Z0-9_]+)=(.*)$/);
    if (m) out[m[1]] = m[2].replace(/^"(.*)"$/, '$1').replace(/^'(.*)'$/, '$1');
  }
  return out;
}

const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

/** Rastgele Base32 TOTP sırrı (160 bit). */
export function randomBase32(bytes = 20) {
  let bits = '';
  for (const b of crypto.randomBytes(bytes)) bits += b.toString(2).padStart(8, '0');
  let out = '';
  for (let i = 0; i + 5 <= bits.length; i += 5) out += B32[parseInt(bits.slice(i, i + 5), 2)];
  return out;
}

/** Çalışma kimliği: kurulum sırasında üretilir, test süreçleri aynı dosyadan okur. */
export function createRun() {
  fs.mkdirSync(RUN_DIR, { recursive: true });
  const run = {
    id: Date.now().toString(36),
    password: crypto.randomBytes(18).toString('base64url') + 'aA1!',
    totpSecrets: { owner: randomBase32(), admin: randomBase32() },
    iyzicoApiKey: 'e2e-' + crypto.randomBytes(8).toString('hex'),
    iyzicoSecret: crypto.randomBytes(24).toString('hex'),
    puppetToken: crypto.randomBytes(16).toString('hex'),
    appKey: 'base64:' + crypto.randomBytes(32).toString('base64'),
  };
  fs.writeFileSync(RUN_FILE, JSON.stringify(run), { mode: 0o600 });
  return run;
}

export function loadRun() {
  if (!fs.existsSync(RUN_FILE)) throw new Error('Uçtan uca çalışma kaydı yok: önce kurulum (global setup) çalışmalıdır.');
  return JSON.parse(fs.readFileSync(RUN_FILE, 'utf8'));
}

export const emailFor = (role) => `e2e-${role}@example.test`;

/** Sunucu ve komutlar için süreç ortamı: gerçek ortam değişkenleri `.env` dosyasını ezer (Laravel kuralı). */
export function appEnv(run) {
  const dot = readDotEnv();
  const storage = STORAGE_DIR;
  return {
    ...process.env,
    E2E_HARNESS: '1',
    E2E_PASSWORD: run.password,
    E2E_TOTP_SECRET_OWNER: run.totpSecrets.owner,
    E2E_TOTP_SECRET_ADMIN: run.totpSecrets.admin,
    APP_ENV: 'local',
    APP_DEBUG: 'false',
    APP_KEY: run.appKey,
    APP_URL: BASE_URL,
    DB_DATABASE: TEST_DATABASE,
    DB_USERNAME: dot.DB_USERNAME ?? '',
    DB_PASSWORD: dot.DB_PASSWORD ?? '',
    LARAVEL_STORAGE_PATH: storage,
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'log',
    BROADCAST_CONNECTION: 'log',
    LOG_CHANNEL: 'single',
    LOG_STACK: 'single',
    SCOUT_DRIVER: 'database',
    PAGE_CACHE_ENABLED: 'false',
    MONITORING_ALLOW_PRIVATE_TARGETS: 'true',
    COMMS_WEBHOOK_ALLOW_PRIVATE: 'true',
    SECURITY_LOCKOUT_PER_IP_ATTEMPTS: '1000',
    PWA_THROTTLE_PER_MINUTE: '100000',
    SEO_THROTTLE_PER_MINUTE: '100000',
    IYZICO_API_KEY: run.iyzicoApiKey,
    IYZICO_SECRET_KEY: run.iyzicoSecret,
    IYZICO_BASE_URL: `${PUPPET_URL}/sandbox`,
    LICENSE_SIGNING_KEYS_DIRECTORY: path.join(storage, 'keys'),
    LICENSE_SIGNING_BITS: '2048',
    LICENSE_LIMIT_ACTIVATE: '1000',
    LICENSE_LIMIT_ACTIVATE_IP: '1000',
    LICENSE_LIMIT_CHECK: '1000',
    LICENSE_LIMIT_GLOBAL: '10000',
    LICENSE_LIMIT_INVALID: '1000',
    ADMIN_EMAIL: emailFor('owner'),
    ADMIN_PASSWORD: run.password,
    SENTRY_LARAVEL_DSN: '',
  };
}
