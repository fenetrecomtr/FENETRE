<?php

use App\Services\Ops\Deploy\PackageBuilder;
use App\Services\Ops\Deploy\PackageFilter;
use Tests\TestCase;

uses(TestCase::class);

/*
| Dağıtım paketine girecek dosyalar (gerçek proje ağacı üzerinde, arşiv üretmeden): yalnız çalışma zamanı
| dosyaları bulunur; yönetim, test, belge ve sır dosyaları bulunamaz. Arşivin kendisi yayın provasında denetlenir.
*/

/**
 * Pakete girecek yollar (proje köküne göre).
 *
 * @return list<string>
 */
function packagedPaths(): array
{
    return (new PackageBuilder(new PackageFilter))->select(base_path());
}

/* Kök `.htaccess` paylaşımlı hostingte istekleri `public/` klasörüne yönlendirir; ZIP'i hostinge yükleyen müşteri için çalışma zamanı dosyasıdır. */
it('ships only runtime top-level entries', function () {
    $allowed = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'storage', 'vendor', 'artisan', 'composer.json', 'composer.lock', '.env.example', 'VERSION', '.htaccess'];
    $top = array_values(array_unique(array_map(fn (string $path): string => explode('/', $path)[0], packagedPaths())));

    expect(array_values(array_diff($top, $allowed)))->toBe([]);
});

it('never ships markdown, secrets, IDE or AI configuration files at any depth', function () {
    $pattern = '#(^|/)(\.DS_Store|auth\.json|AGENTS\.md|CLAUDE\.md|phpunit\.xml|\.mcp\.json|boost\.json)$|\.md$|\.pem$|\.key$|\.sql(\.gz)?$|(^|/)\.env(\.[a-z]+)?$#i';
    $found = array_values(array_filter(packagedPaths(), fn (string $path): bool => preg_match($pattern, $path) === 1 && $path !== '.env.example'));

    expect($found)->toBe([]);
});

it('keeps development directories out of the package', function () {
    $forbidden = ['tests', 'deploy', 'docs', 'ops', 'node_modules', '.claude', '.idea', '.vscode', '.cursor', '.agents', '.windsurf', '.devin', '.cascade', '.git', '.github', 'dist'];
    $top = array_map(fn (string $path): string => explode('/', $path)[0], packagedPaths());

    expect(array_values(array_intersect($forbidden, $top)))->toBe([]);
});

it('keeps the environment template in the package for new-key comparison', function () {
    expect(packagedPaths())->toContain('.env.example')->toContain('artisan')->toContain('VERSION');
});

it('never ships the end-to-end suite or its run secrets, even when a run directory exists', function () {
    $run = base_path('e2e/.run');
    $created = ! is_dir($run);
    $existing = is_file($run.'/run.json') ? file_get_contents($run.'/run.json') : null;
    @mkdir($run, 0o700, true);
    file_put_contents($run.'/run.json', '{"password":"never-packaged"}');

    try {
        $paths = packagedPaths();
    } finally {
        // Gerçek bir koşunun çıktısı varsa içeriği geri yazılır; yalnız testin oluşturduğu dosya/dizin silinir.
        if ($existing !== null) {
            file_put_contents($run.'/run.json', $existing);
        } else {
            @unlink($run.'/run.json');
        }

        if ($created) {
            @rmdir($run);
        }
    }

    expect(array_values(array_filter($paths, fn (string $path): bool => str_starts_with($path, 'e2e/') || str_contains($path, '/.run/') || str_ends_with($path, '.log'))))->toBe([]);
});

it('keeps e2e run output out of version control', function () {
    expect(file_get_contents(base_path('.gitignore')))->toContain('/e2e/.run');
});
