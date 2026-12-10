<?php

use App\Services\Ops\Deploy\DeployException;
use App\Services\Ops\Deploy\PackageBuilder;
use App\Services\Ops\Deploy\PackageFilter;
use App\Services\Ops\Deploy\PackageStager;
use Illuminate\Support\Facades\Process;
use Tests\Support\OpsDeployFixtures;

beforeEach(function () {
    $this->work = OpsDeployFixtures::directory();
    $this->source = $this->work.'/src';
    mkdir($this->source);
    $this->files = OpsDeployFixtures::projectSource($this->source);
});

afterEach(fn () => OpsDeployFixtures::cleanup($this->work));

it('selects exactly the allowed files from a fixture project', function () {
    $selected = (new PackageBuilder(new PackageFilter))->select($this->source);

    expect($selected)->toBe(collect($this->files['allowed'])->sort()->values()->all());
});

it('builds an archive with a checksum, a manifest and no forbidden file', function () {
    $builder = new PackageBuilder(new PackageFilter);
    $result = $builder->build($this->source, $this->work.'/out', '1.2.3', str_repeat('b', 40));

    $paths = $builder->listArchive($result['archive']);

    expect($paths)->toContain(PackageBuilder::MANIFEST, '.env.example', 'artisan', 'vendor/autoload.php', 'public/build/manifest.json')
        ->and(array_intersect($paths, $this->files['forbidden']))->toBe([])
        ->and($builder->audit($paths))->toBe([])
        ->and($result['sha256'])->toBe(hash_file('sha256', $result['archive']))
        ->and(file_get_contents($result['checksum_file']))->toBe($result['sha256'].'  '.basename($result['archive']).PHP_EOL);

    $manifest = json_decode((string) file_get_contents('phar://'.$result['archive'].'/'.PackageBuilder::MANIFEST), true);
    expect($manifest['version'])->toBe('1.2.3')->and($manifest['git_sha'])->toBe(str_repeat('b', 40))
        ->and($manifest['composer_lock_sha256'])->toBe(hash('sha256', 'x'));
});

it('audits forbidden entries independently of the selection', function () {
    $builder = new PackageBuilder(new PackageFilter);

    expect($builder->audit(['artisan', 'docs/a.md', '.env', 'tests/X.php', 'app/Http/.DS_Store', PackageBuilder::MANIFEST]))
        ->toBe(['docs/a.md', '.env', 'tests/X.php', 'app/Http/.DS_Store']);
});

it('refuses to package a missing source directory', function () {
    (new PackageBuilder(new PackageFilter))->select($this->work.'/nope');
})->throws(DeployException::class);

it('removes the archive when a forbidden file slips through the filter', function () {
    // Seçimi gevşek, denetimi sıkı bir süzgeç: arşiv üretilir ama denetim yakalar ve siler.
    $builder = new class(new PackageFilter) extends PackageBuilder
    {
        public function select(string $source): array
        {
            return [...parent::select($source), 'AGENTS.md'];
        }
    };

    expect(fn () => $builder->build($this->source, $this->work.'/out', '1.0.0'))->toThrow(DeployException::class)
        ->and(glob($this->work.'/out/*.tar.gz'))->toBe([]);
});

it('creates the package through the command and supports dry runs', function () {
    $this->artisan('ops:package', ['--source' => $this->source, '--output' => $this->work.'/out', '--dry-run' => true])->assertSuccessful();
    expect(glob($this->work.'/out/*'))->toBeEmpty();

    $this->artisan('ops:package', ['--source' => $this->source, '--output' => $this->work.'/out', '--release-version' => '2.0.0'])->assertSuccessful();
    expect(glob($this->work.'/out/*.tar.gz'))->toHaveCount(1)->and(glob($this->work.'/out/*.sha256'))->toHaveCount(1);
});

it('keeps every forbidden file out of the real project package', function () {
    $selected = (new PackageBuilder(new PackageFilter))->select(base_path());

    $forbiddenPrefixes = ['tests/', 'deploy/', 'docs/', 'backup/', '.claude/', '.cursor/', '.agents/', '.windsurf/', '.devin/', '.cascade/', '.idea/', '.vscode/', 'storage/', 'node_modules/', '.git/', 'dist/'];
    $forbiddenFiles = ['AGENTS.md', 'CLAUDE.md', 'README.md', '.env', 'auth.json', 'boost.json', '.mcp.json', 'phpunit.xml', 'phpstan.neon', 'package.json', 'vite.config.js', '.gitattributes'];

    $offenders = array_filter($selected, fn (string $path): bool => str_ends_with($path, '.md')
        || in_array($path, $forbiddenFiles, true)
        || str_contains($path, '.DS_Store')
        || array_any($forbiddenPrefixes, fn (string $prefix): bool => str_starts_with($path, $prefix)));

    expect(array_values($offenders))->toBe([])
        ->and($selected)->toContain('artisan', 'composer.json', '.env.example', 'config/ops.php')
        ->and($selected)->toContain('vendor/autoload.php');
});

it('refuses to package a tree that contains development dependencies', function () {
    mkdir($this->source.'/vendor/phpunit/phpunit', 0o755, true);
    is_dir($this->source.'/vendor/composer') || mkdir($this->source.'/vendor/composer', 0o755, true);
    file_put_contents($this->source.'/vendor/composer/installed.json', json_encode([
        'packages' => [['name' => 'pestphp/pest'], ['name' => 'laravel/framework']],
        'dev' => true,
        'dev-package-names' => ['pestphp/pest'],
    ]));

    $builder = new PackageBuilder(new PackageFilter);

    expect($builder->developmentPackages($this->source))->toBe(['pestphp/pest', 'phpunit/phpunit'])
        ->and(fn () => $builder->build($this->source, $this->work.'/out', '1.0.0'))->toThrow(DeployException::class, 'dev_dependencies')
        ->and(glob($this->work.'/out/*.tar.gz') ?: [])->toBe([]);

    $this->artisan('ops:package', ['--source' => $this->source, '--output' => $this->work.'/out'])->assertFailed();
});

it('builds large packages with the system tar instead of the quadratic phar loop', function () {
    for ($index = 0; $index < 1500; $index++) {
        file_put_contents($this->source.'/app/Generated'.$index.'.php', '<?php');
    }

    $started = microtime(true);
    $builder = new PackageBuilder(new PackageFilter);
    $result = $builder->build($this->source, $this->work.'/out', '1.0.0');
    $elapsed = microtime(true) - $started;

    expect($builder->listArchive($result['archive']))->toContain('app/Generated1499.php', PackageBuilder::MANIFEST)
        ->and($elapsed)->toBeLessThan(30.0);
});

it('stages a clean copy with a production-only install and removes the credentials file', function () {
    file_put_contents($this->source.'/auth.json', '{}');
    file_put_contents($this->source.'/package.json', '{}');
    Process::fake();

    $stager = new PackageStager;
    $staging = $stager->stage($this->source);

    Process::assertRan(fn ($process): bool => is_array($process->command) && in_array('--no-dev', $process->command, true) && in_array('composer', $process->command, true));
    Process::assertRan(fn ($process): bool => is_array($process->command) && array_slice($process->command, 0, 2) === ['npm', 'ci']);
    Process::assertRan(fn ($process): bool => is_array($process->command) && $process->command === ['npm', 'run', 'build']);

    expect(file_exists($staging.'/auth.json'))->toBeFalse()
        ->and(file_exists($staging.'/artisan'))->toBeTrue()
        ->and(file_exists($staging.'/package.json'))->toBeTrue()
        ->and(file_exists($staging.'/.env.example'))->toBeTrue()
        ->and(file_exists($staging.'/.env'))->toBeFalse()
        ->and(is_dir($staging.'/vendor'))->toBeFalse();

    $stager->cleanup($staging);
    expect(is_dir($staging))->toBeFalse();
});

it('aborts staging and cleans up when an install step fails', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);

    // Paylaşılan temp dizinindeki başka koşuların artıkları sayılmaz: yalnız bu çağrıyla oluşan dizin aranır.
    $before = glob(sys_get_temp_dir().'/package-stage-*') ?: [];
    $stager = new PackageStager;

    expect(fn () => $stager->stage($this->source))->toThrow(DeployException::class, 'staging_step_failed')
        ->and(array_diff(glob(sys_get_temp_dir().'/package-stage-*') ?: [], $before))->toBe([]);
});

it('keeps an unknown top-level file out of the package even though no exclusion rule names it', function () {
    file_put_contents($this->source.'/"', 'stray junk');
    file_put_contents($this->source.'/scratch.txt', 'x');

    $selected = (new PackageBuilder(new PackageFilter))->select($this->source);

    expect($selected)->not->toContain('"')->not->toContain('scratch.txt')->toContain('artisan', 'app/Models/Thing.php');
});

it('renders deploy failures in the active locale while keeping the exception message locale neutral', function () {
    $exception = DeployException::because('target_missing', ['release' => 'release-20260101000000']);

    app()->setLocale('en');
    expect($exception->translated())->toBe('Target release not found: release-20260101000000');

    app()->setLocale('de');
    expect($exception->translated())->toBe('Ziel-Release nicht gefunden: release-20260101000000')
        ->and($exception->getMessage())->toContain('target_missing');
});
