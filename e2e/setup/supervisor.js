// Uygulama sunucusu gözetmeni: PHP yerleşik sunucusunu başlatır ve beklenmedik biçimde kapanırsa yeniden başlatır
// (aynı makinede çalışan diğer süreçler `php` süreçlerini sonlandırabilir; koşu bundan etkilenmemelidir).
import { spawn } from 'node:child_process';

const [port, router, ...extra] = process.argv.slice(2);
let stopping = false;
let child;

function launch() {
  child = spawn('php', [...extra, '-S', `localhost:${port}`, router], { stdio: 'inherit', env: { ...process.env, PHP_CLI_SERVER_WORKERS: '4' } });
  child.on('exit', () => {
    if (!stopping) setTimeout(launch, 200);
  });
}

const stop = () => {
  stopping = true;
  child?.kill('SIGTERM');
  process.exit(0);
};
process.on('SIGTERM', stop);
process.on('SIGINT', stop);

launch();
