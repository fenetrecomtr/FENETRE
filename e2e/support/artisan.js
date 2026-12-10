// Artisan çağrıları: her zaman test veritabanına ve çalışma kimliğine bağlı ortamla çalışır.
import { execFileSync } from 'node:child_process';
import { PROJECT_ROOT, TEST_DATABASE, appEnv, loadRun, readDotEnv } from './env.js';

/** Geliştirme veritabanına yanlışlıkla dokunmayı önleyen son kapı. */
function assertSafeTarget(env) {
  const { DB_DATABASE: primary, DB_TEST_DATABASE: pestDatabase } = readDotEnv();
  // E2E, geliştirme veritabanından ve Pest'in paylaşılan test veritabanından ayrı, son ekli kendi veritabanını kullanır.
  if (!/_testing(_[a-z0-9]+)?$/.test(env.DB_DATABASE) || env.DB_DATABASE === primary || env.DB_DATABASE === pestDatabase || env.DB_DATABASE !== TEST_DATABASE) {
    throw new Error(`Güvensiz veritabanı hedefi: ${env.DB_DATABASE}`);
  }
}

/** `php artisan <args>` çalıştırır; çıktıyı metin olarak döndürür. */
export function artisan(args, { run = loadRun(), input } = {}) {
  const env = appEnv(run);
  assertSafeTarget(env);
  return execFileSync('php', ['artisan', ...args], { cwd: PROJECT_ROOT, env, encoding: 'utf8', input, stdio: ['pipe', 'pipe', 'pipe'], maxBuffer: 64 * 1024 * 1024 });
}

/** Test veritabanında tek bir SELECT çalıştırır (`e2e:query`). */
export function query(sql, bindings = []) {
  const args = ['e2e:query', sql, ...bindings.map((b) => `--binding=${b}`)];
  return JSON.parse(artisan(args).trim());
}

/** Tüm tabloların satır sayısı: test veritabanı için. */
export function counts() {
  return JSON.parse(artisan(['e2e:count']).trim());
}

/**
 * Geliştirme veritabanının satır sayıları ve hesap parmak izi (yalnız okuma; koşu öncesi/sonrası karşılaştırma için).
 * Veritabanı o an erişilemezse (örn. başka bir çalışma yeniden kuruyorsa) `unavailable` ile döner.
 */
export function devCounts(run = loadRun()) {
  const env = { ...appEnv(run), DB_DATABASE: readDotEnv().DB_DATABASE };
  const read = (...args) => JSON.parse(execFileSync('php', ['artisan', ...args], { cwd: PROJECT_ROOT, env, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] }).trim());
  const adminEmail = readDotEnv().ADMIN_EMAIL;

  // Geliştirme veritabanı başka çalışmalar tarafından yeniden kurulurken geçici olarak tablo eksik olabilir: birkaç kez denenir.
  for (let attempt = 1; ; attempt += 1) {
    try {
      return { counts: read('e2e:count'), adminFingerprint: read('e2e:users-fingerprint', `--email=${adminEmail}`) };
    } catch (error) {
      if (attempt >= 3) return { counts: null, adminFingerprint: null, unavailable: String(error.message).split('\n')[0] };
      Atomics.wait(new Int32Array(new SharedArrayBuffer(4)), 0, 0, 2000);
    }
  }
}
