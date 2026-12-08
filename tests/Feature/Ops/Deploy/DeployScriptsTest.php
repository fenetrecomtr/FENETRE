<?php

use App\Services\Ops\Deploy\PackageBuilder;
use App\Services\Ops\Deploy\PackageFilter;
use Illuminate\Support\Facades\Process;
use Tests\Support\OpsDeployFixtures;

/*
| Sunucu betikleri yerelde, geçici bir dağıtım kökünde ve sahte PHP ile uçtan uca çalıştırılır:
| gerçek sunucuya, hizmetlere veya veritabanına dokunulmaz (SKIP_HOOKS=1).
*/

beforeEach(function () {
    $this->work = OpsDeployFixtures::directory();
    $this->root = $this->work.'/root';
    $this->log = $this->work.'/php.log';
    $this->fakePhp = OpsDeployFixtures::fakePhp($this->work);
    mkdir($this->root.'/shared', 0o755, true);
    file_put_contents($this->root.'/shared/.env', "APP_URL=https://example.test\n");

    $source = $this->work.'/src';
    mkdir($source);
    OpsDeployFixtures::projectSource($source);
    $this->package = (new PackageBuilder(new PackageFilter))->build($source, $this->work.'/dist', '1.0.0', str_repeat('c', 40))['archive'];

    $this->scripts = base_path('deploy/scripts');

    $this->run = function (string $script, array $arguments = [], array $env = []) {
        return Process::env([
            'DEPLOY_CONFIG' => '/nonexistent', 'DEPLOY_ROOT' => $this->root, 'PHP_BIN' => $this->fakePhp, 'FAKE_PHP_LOG' => $this->log,
            'SKIP_HOOKS' => '1', 'SMOKE_CMD' => 'true', 'MIN_FREE_GB' => '0', 'KEEP_RELEASES' => '2', ...$env,
        ])->run(['bash', $this->scripts.'/'.$script, ...$arguments]);
    };

    $this->current = fn (): string => basename((string) readlink($this->root.'/current'));
    $this->phpCalls = fn (): string => is_file($this->log) ? (string) file_get_contents($this->log) : '';
});

afterEach(fn () => OpsDeployFixtures::cleanup($this->work));

it('has syntactically valid shell scripts', function (string $script) {
    expect(Process::run(['bash', '-n', base_path('deploy/scripts/'.$script)])->successful())->toBeTrue();
})->with(['common.sh', 'deploy.sh', 'rollback.sh', 'keys-setup.sh']);

it('deploys a package into a release directory and switches the current link atomically', function () {
    $result = ($this->run)('deploy.sh', [$this->package, '--first'], ['RELEASE_STAMP' => '20261201000000']);

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput())
        ->and(($this->current)())->toBe('release-20261201000000');

    $release = $this->root.'/releases/release-20261201000000';
    expect(is_link($release.'/.env'))->toBeTrue()
        ->and(is_link($release.'/storage'))->toBeTrue()
        ->and(is_dir($release.'/bootstrap/cache'))->toBeTrue()
        ->and(is_file($release.'/AGENTS.md'))->toBeFalse()
        ->and(is_dir($release.'/tests'))->toBeFalse()
        ->and(is_file($release.'/.release-manifest.json'))->toBeTrue();

    $calls = ($this->phpCalls)();
    expect($calls)->toContain('ops:env:check')->toContain('migrate --force')->toContain('config:cache')->toContain('queue:restart')
        ->toContain('ops:deploy:record --status=started')->toContain('ops:deploy:record --status=succeeded')
        ->not->toContain('ops:backup'); // İlk kurulumda yedek alınmaz.
});

it('backs up before migrating on later deployments and prunes old releases', function () {
    foreach (['20261201000000', '20261202000000', '20261203000000'] as $stamp) {
        $result = ($this->run)('deploy.sh', [$this->package], ['RELEASE_STAMP' => $stamp]);
        expect($result->successful())->toBeTrue($result->output().$result->errorOutput());
    }

    $calls = ($this->phpCalls)();
    expect(strpos($calls, 'ops:backup --type=database --trigger=predeploy'))->toBeLessThan(strrpos($calls, 'migrate --force'))
        ->and(glob($this->root.'/releases/release-*'))->toHaveCount(2)
        ->and(($this->current)())->toBe('release-20261203000000');
});

it('leaves the live release untouched when migration fails', function () {
    ($this->run)('deploy.sh', [$this->package, '--first'], ['RELEASE_STAMP' => '20261201000000'])->throw();

    $result = ($this->run)('deploy.sh', [$this->package], ['RELEASE_STAMP' => '20261202000000', 'FAKE_PHP_FAIL' => 'migrate --force']);

    expect($result->failed())->toBeTrue()
        ->and(($this->current)())->toBe('release-20261201000000')
        ->and(is_dir($this->root.'/releases/release-20261202000000'))->toBeFalse()
        ->and(is_dir($this->root.'/releases/failed-20261202000000'))->toBeTrue()
        ->and(($this->phpCalls)())->toContain('--status=failed')->toContain('--failure-stage=migrate');
});

it('rolls back automatically when the smoke test fails', function () {
    ($this->run)('deploy.sh', [$this->package, '--first'], ['RELEASE_STAMP' => '20261201000000'])->throw();

    $result = ($this->run)('deploy.sh', [$this->package], ['RELEASE_STAMP' => '20261202000000', 'SMOKE_CMD' => 'false']);

    expect($result->failed())->toBeTrue()
        ->and(($this->current)())->toBe('release-20261201000000')
        ->and(($this->phpCalls)())->toContain('--failure-stage=smoke');
});

it('aborts before touching anything when the checksum or env check fails', function () {
    file_put_contents($this->package.'.sha256', str_repeat('0', 64).'  '.basename($this->package).PHP_EOL);
    expect(($this->run)('deploy.sh', [$this->package, '--first'])->failed())->toBeTrue()
        ->and(is_link($this->root.'/current'))->toBeFalse();

    $good = hash_file('sha256', $this->package);
    file_put_contents($this->package.'.sha256', $good.'  '.basename($this->package).PHP_EOL);
    $result = ($this->run)('deploy.sh', [$this->package, '--first'], ['RELEASE_STAMP' => '20261201000000', 'FAKE_PHP_FAIL' => 'ops:env:check']);

    expect($result->failed())->toBeTrue()
        ->and(is_link($this->root.'/current'))->toBeFalse()
        ->and(($this->phpCalls)())->not->toContain('migrate');
});

it('refuses a concurrent deployment while the lock is held', function () {
    mkdir($this->root.'/.deploy.lock.d');

    expect(($this->run)('deploy.sh', [$this->package, '--first'])->failed())->toBeTrue()
        ->and(is_link($this->root.'/current'))->toBeFalse();
});

it('rolls back with rollback.sh and records it', function () {
    foreach (['20261201000000', '20261202000000'] as $stamp) {
        ($this->run)('deploy.sh', [$this->package], ['RELEASE_STAMP' => $stamp, 'FAKE_PHP_FAIL' => 'zzz', 'SKIP_BACKUP' => '1'])->throw();
    }
    expect(($this->current)())->toBe('release-20261202000000');

    $result = ($this->run)('rollback.sh');

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput())
        ->and(($this->current)())->toBe('release-20261201000000')
        ->and(is_dir($this->root.'/releases/release-20261202000000'))->toBeTrue()
        ->and(($this->phpCalls)())->toContain('--status=rolled_back --release=release-20261202000000');

    // Daha eski sürüm kalmadı: ikinci geri alma reddedilir ve bağ değişmez.
    expect(($this->run)('rollback.sh')->failed())->toBeTrue()
        ->and(($this->current)())->toBe('release-20261201000000');
});

it('supports rollback.sh with an explicit target and rejects invalid names', function () {
    foreach (['20261201000000', '20261202000000', '20261203000000'] as $stamp) {
        ($this->run)('deploy.sh', [$this->package], ['RELEASE_STAMP' => $stamp, 'KEEP_RELEASES' => '5'])->throw();
    }

    expect(($this->run)('rollback.sh', ['release-20261201000000'])->successful())->toBeTrue()
        ->and(($this->current)())->toBe('release-20261201000000')
        ->and(($this->run)('rollback.sh', ['../../etc'])->failed())->toBeTrue()
        ->and(($this->run)('rollback.sh', ['release-29990101000000'])->failed())->toBeTrue();
});

it('creates a private key directory and rejects paths inside releases', function () {
    $keys = $this->work.'/keys';

    expect(Process::run(['bash', $this->scripts.'/keys-setup.sh', $keys])->successful())->toBeTrue()
        ->and(fileperms($keys) & 0o777)->toBe(0o700)
        ->and(Process::run(['bash', $this->scripts.'/keys-setup.sh', '/srv/site/releases/release-1/keys'])->failed())->toBeTrue()
        ->and(Process::run(['bash', $this->scripts.'/keys-setup.sh', 'relative/dir'])->failed())->toBeTrue();
});

it('smoke test probes the real health endpoints and fails closed instead of silently passing', function () {
    $common = (string) file_get_contents(base_path('deploy/scripts/common.sh'));

    expect($common)->toContain('/health ')
        ->and($common)->toContain('ops:health --signed-url')
        ->and($common)->not->toContain('/ops/health')
        ->and($common)->toContain('imzalı sağlık bağlantısı üretilemedi');
});

it('seeds system data and the first admin only on the first deployment', function () {
    ($this->run)('deploy.sh', [$this->package, '--first'], ['RELEASE_STAMP' => '20261201000000'])->throw();
    $first = ($this->phpCalls)();

    expect($first)->toContain('SystemDataSeeder')->toContain('AdminUserSeeder');
    expect(strpos($first, 'SystemDataSeeder'))->toBeLessThan(strpos($first, 'AdminUserSeeder'));

    file_put_contents($this->log, '');
    ($this->run)('deploy.sh', [$this->package], ['RELEASE_STAMP' => '20261202000000'])->throw();

    expect(($this->phpCalls)())->not->toContain('SystemDataSeeder');
});

it('takes the pre-deploy backup with the previous live release, not the new code', function () {
    ($this->run)('deploy.sh', [$this->package, '--first'], ['RELEASE_STAMP' => '20261201000000'])->throw();
    ($this->run)('deploy.sh', [$this->package], ['RELEASE_STAMP' => '20261202000000'])->throw();

    $backupLine = collect(explode("\n", ($this->phpCalls)()))->first(fn (string $line): bool => str_contains($line, 'ops:backup --type=database'));

    expect($backupLine)->toStartWith($this->root.'/current ::');
});

it('smoke-tests only liveness on the first deployment and cleans up a dangling current link on failure', function () {
    $bin = OpsDeployFixtures::fakeCurl($this->work);
    $env = ['SMOKE_CMD' => '', 'SMOKE_BASE_URL' => 'https://site.invalid', 'PATH' => $bin.':'.getenv('PATH'), 'FAKE_CURL_BODY' => '{"status":"critical","checks":{}}'];

    // Derin sağlık "critical" olsa da ilk kurulum yalnız canlılığa bakar.
    $ok = ($this->run)('deploy.sh', [$this->package, '--first'], [...$env, 'RELEASE_STAMP' => '20261201000000']);
    expect($ok->successful())->toBeTrue($ok->output().$ok->errorOutput())
        ->and(($this->current)())->toBe('release-20261201000000');

    // Sonraki dağıtımda aynı "critical" yanıt duman testini düşürür ve önceki sürüme dönülür.
    $second = ($this->run)('deploy.sh', [$this->package], [...$env, 'RELEASE_STAMP' => '20261202000000']);
    expect($second->failed())->toBeTrue()->and(($this->current)())->toBe('release-20261201000000');

    // Canlılık da başarısızsa ilk kurulumda asılı kalan bağ kaldırılır.
    OpsDeployFixtures::cleanup($this->root);
    mkdir($this->root.'/shared', 0o755, true);
    file_put_contents($this->root.'/shared/.env', "APP_URL=https://example.test\n");
    $down = ($this->run)('deploy.sh', [$this->package, '--first'], [...$env, 'FAKE_CURL_CODE' => '500', 'RELEASE_STAMP' => '20261203000000']);

    expect($down->failed())->toBeTrue()->and(is_link($this->root.'/current'))->toBeFalse();
});

it('verifies TLS during the smoke test unless explicitly told otherwise', function () {
    $common = (string) file_get_contents(base_path('deploy/scripts/common.sh'));

    expect($common)->not->toMatch('/curl\s+-k/')
        ->and($common)->toContain('SMOKE_INSECURE');
});

it('empties the shared page cache before warming it, after a deploy and after a rollback', function () {
    expect(($this->run)('deploy.sh', [$this->package, '--first'], ['RELEASE_STAMP' => '20261201000000'])->successful())->toBeTrue()
        ->and(($this->phpCalls)())->toContain('release-20261201000000 :: artisan site:warm --fresh');

    expect(($this->run)('deploy.sh', [$this->package], ['RELEASE_STAMP' => '20261202000000'])->successful())->toBeTrue();
    file_put_contents($this->log, '');

    expect(($this->run)('rollback.sh')->successful())->toBeTrue()
        ->and(($this->phpCalls)())->toContain('release-20261201000000 :: artisan site:warm --fresh');
});
