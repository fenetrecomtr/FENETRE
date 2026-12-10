// Uçtan uca yığın yönetimi: korumalar, test veritabanı kurulumu, kukla ve uygulama sunucusu, temizlik ve artık veri doğrulaması.
import { spawn } from 'node:child_process';
import fs from 'node:fs';
import net from 'node:net';
import path from 'node:path';
import { artisan, counts, devCounts } from '../support/artisan.js';
import { AUTH_DIR, BASE_URL, PORTS, PROJECT_ROOT, PUPPET_URL, RUN_DIR, STORAGE_DIR, TEST_DATABASE, appEnv, createRun, loadRun } from '../support/env.js';

const PID_FILE = path.join(RUN_DIR, 'pids.json');
const SNAPSHOT_FILE = path.join(RUN_DIR, 'snapshots.json');

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

/** Port dinleniyor mu? */
function isListening(port) {
  return new Promise((resolve) => {
    const socket = net.connect({ port, host: '127.0.0.1' });
    socket.once('connect', () => { socket.destroy(); resolve(true); });
    socket.once('error', () => resolve(false));
  });
}

async function waitFor(url, label, timeoutMs = 60_000) {
  const deadline = Date.now() + timeoutMs;
  while (Date.now() < deadline) {
    try {
      const response = await fetch(url);
      if (response.status < 500) return;
    } catch { /* henüz hazır değil */ }
    await sleep(300);
  }
  throw new Error(`${label} ${timeoutMs} ms içinde hazır olmadı (${url}).`);
}

/** Önceki koşudan kalan süreçleri sonlandırır (yalnız bu harness'in kaydettiği PID'ler). */
function killRecorded() {
  if (!fs.existsSync(PID_FILE)) return;
  for (const pid of JSON.parse(fs.readFileSync(PID_FILE, 'utf8'))) {
    // Süreç grubu sonlandırılır: PHP sunucusu işçi süreçleri çatallar.
    try { process.kill(-pid, 'SIGTERM'); } catch { /* zaten kapalı */ }
  }
  fs.rmSync(PID_FILE, { force: true });
}

function spawnDetached(command, args, { env, cwd, logFile }) {
  const out = fs.openSync(logFile, 'a');
  const child = spawn(command, args, { cwd, env, stdio: ['ignore', out, out], detached: true });
  child.unref();
  return child.pid;
}

function prepareStorage() {
  fs.rmSync(STORAGE_DIR, { recursive: true, force: true });
  for (const dir of ['framework/cache/data', 'framework/sessions', 'framework/views', 'framework/testing', 'logs', 'app/public', 'keys']) {
    fs.mkdirSync(path.join(STORAGE_DIR, dir), { recursive: true });
  }
  fs.chmodSync(path.join(STORAGE_DIR, 'keys'), 0o700);
}

/** Kurulum: her koşu temiz bir test veritabanıyla başlar (idempotent). */
export async function start() {
  killRecorded();
  for (const port of [PORTS.app, PORTS.puppet]) {
    if (await isListening(port)) throw new Error(`${port} portu meşgul; koşu başlamaz (sessizce başka port seçilmez).`);
  }

  fs.rmSync(RUN_DIR, { recursive: true, force: true });
  fs.rmSync(AUTH_DIR, { recursive: true, force: true });
  fs.mkdirSync(AUTH_DIR, { recursive: true });
  const run = createRun();
  prepareStorage();

  const before = devCounts(run);
  artisan(['migrate:fresh', '--force'], { run });
  const pristine = counts();
  artisan(['licensing:keys:generate'], { run });
  artisan(['e2e:prepare'], { run });
  fs.writeFileSync(SNAPSHOT_FILE, JSON.stringify({ devBefore: before, pristine }));

  const env = appEnv(run);
  const puppetEnv = {
    ...process.env,
    E2E_PUPPET_PORT: String(PORTS.puppet),
    E2E_APP_URL: BASE_URL,
    E2E_IYZICO_API_KEY: run.iyzicoApiKey,
    E2E_IYZICO_SECRET: run.iyzicoSecret,
    E2E_PUPPET_TOKEN: run.puppetToken,
  };
  const puppetPid = spawnDetached('node', [path.join(PROJECT_ROOT, 'e2e/puppet/server.js')], { env: puppetEnv, cwd: PROJECT_ROOT, logFile: path.join(RUN_DIR, 'puppet.log') });
  const router = path.join(PROJECT_ROOT, 'e2e/setup/router.php');
  const appPid = spawnDetached('node', [
    path.join(PROJECT_ROOT, 'e2e/setup/supervisor.js'), String(PORTS.app), router,
    // Yerleşik sunucuda $_ENV boş kalmasın: LARAVEL_STORAGE_PATH gibi yalıtım değişkenleri okunabilsin.
    '-d', 'variables_order=EGPCS',
    '-d', 'upload_max_filesize=64M', '-d', 'post_max_size=64M', '-d', 'memory_limit=512M',
  ], { env, cwd: path.join(PROJECT_ROOT, 'public'), logFile: path.join(RUN_DIR, 'app.log') });
  fs.writeFileSync(PID_FILE, JSON.stringify([puppetPid, appPid]));

  await waitFor(`${PUPPET_URL}/health`, 'Kukla sağlayıcı');
  await waitFor(`${BASE_URL}/up`, `Uygulama (${PORTS.app})`);
  return run;
}

/**
 * Yıkım: süreçleri durdurur ve test veritabanını `migrate:fresh` ile ilk haline döndürür. Sıfırlamanın işe yaradığını
 * (şema taze kurulumla aynı satır sayılarına döndü) sayımla doğrular; koşunun bıraktığı veri zaten bu sıfırlamayla silinir.
 * Geliştirme veritabanı kıyası yalnız bilgi verir: eşzamanlı geliştirici etkinliği satır sayısını meşru biçimde değiştirebilir,
 * bu yüzden değişim uyarı olarak yazılır; ana yönetim hesabının parmak izi değişirse koşu düşer.
 */
export async function stop() {
  const run = loadRun();
  killRecorded();
  await sleep(500);

  artisan(['migrate:fresh', '--force'], { run });
  const { devBefore, pristine } = JSON.parse(fs.readFileSync(SNAPSHOT_FILE, 'utf8'));
  const after = counts();
  const residue = Object.keys({ ...pristine, ...after }).filter((table) => (pristine[table] ?? 0) !== (after[table] ?? 0));

  const devAfter = devCounts(run);
  const devVerifiable = !devBefore.unavailable && !devAfter.unavailable;
  const adminUnchanged = devVerifiable ? devBefore.adminFingerprint === devAfter.adminFingerprint : null;
  const devChanged = devVerifiable
    ? Object.keys({ ...devBefore.counts, ...devAfter.counts }).filter((table) => (devBefore.counts[table] ?? 0) !== (devAfter.counts[table] ?? 0))
    : null;

  fs.rmSync(STORAGE_DIR, { recursive: true, force: true });
  fs.rmSync(AUTH_DIR, { recursive: true, force: true });

  const verdict = { database: TEST_DATABASE, residueTables: residue, adminAccountUnchanged: adminUnchanged, devTablesChangedDuringRun: devChanged, devDatabaseUnavailable: devBefore.unavailable ?? devAfter.unavailable ?? null };
  console.log(`[e2e] Artık veri doğrulaması: ${JSON.stringify(verdict)}`);
  if (devChanged === null) console.warn('[e2e] UYARI: geliştirme veritabanına erişilemedi; ana yönetim hesabı ve tablo sayımı DOĞRULANAMADI.');
  else if (devChanged.length > 0) console.warn(`[e2e] UYARI: koşu sırasında geliştirme veritabanında satır sayısı değişen tablolar: ${devChanged.join(', ')} (eşzamanlı geliştirici etkinliği olabilir; koşu bunları yazmaz).`);
  if (residue.length > 0) throw new Error(`Koşu sonrası artık veri var: ${residue.join(', ')}`);
  if (adminUnchanged === false) throw new Error('Ana yönetim hesabı koşu sırasında değişti.');
}
