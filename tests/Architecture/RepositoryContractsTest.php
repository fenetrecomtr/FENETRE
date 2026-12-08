<?php

use Tests\Support\ProjectFiles;

/*
| Depo ve paket sözleşmeleri: `.gitattributes` export-ignore listesi, `.gitignore` zorunlu satırları,
| port tablosu, PHP sürümü, betikler, sürüm kaynağı ve README yönlendirmesi mekanik olarak denetlenir.
*/

/** `.gitattributes` içindeki export-ignore satırlarını yol listesi olarak okur. */
function archExportIgnoredPaths(): array
{
    preg_match_all('/^\/?(\S+)\s+export-ignore$/m', ProjectFiles::read('.gitattributes'), $matches);

    return $matches[1];
}

it('keeps .gitattributes export-ignore and the ops config list identical in both directions', function () {
    $configured = config('ops.hygiene.export_ignore');
    $actual = archExportIgnoredPaths();

    expect(array_values(array_diff($configured, $actual)))->toBe([], '.gitattributes içinde eksik')
        ->and(array_values(array_diff($actual, $configured)))->toBe([], 'config/ops.php içinde eksik');
});

it('excludes every development and AI configuration path from the distribution package', function () {
    $required = ['.claude', '.cursor', '.agents', '.windsurf', '.devin', '.cascade', '.idea', '.vscode', 'AGENTS.md', 'CLAUDE.md', 'auth.json', '*.md', '.DS_Store', 'tests'];

    expect(array_values(array_diff($required, config('ops.hygiene.export_ignore'))))->toBe([]);
});

it('ships what the server needs', function () {
    $ignored = config('ops.hygiene.export_ignore');

    foreach (['composer.json', 'composer.lock', '.env.example', 'artisan', 'lang', 'public', 'app', 'config', 'database', 'routes', 'resources/views', 'VERSION'] as $path) {
        expect(in_array($path, $ignored, true))->toBeFalse("Pakette bulunması gereken yol dışlanmış: {$path}");
    }
});

it('lists every required path in .gitignore', function () {
    $lines = array_map('trim', explode("\n", ProjectFiles::read('.gitignore')));
    $normalized = array_map(fn (string $line): string => ltrim($line, '/'), $lines);

    foreach (config('ops.hygiene.gitignore_required') as $path) {
        expect(in_array(ltrim($path, '/'), $normalized, true))->toBeTrue(".gitignore içinde eksik: {$path}");
    }
});

it('declares the fixed port table and avoids foreign ports', function () {
    $ports = config('ops.ports');

    expect($ports)->toMatchArray(['app' => 1113, 'vite' => 5183, 'reverb' => 8113, 'meilisearch' => 7713, 'erp_copy' => 1114, 'payment_stub' => 1115, 'e2e_app' => 1116])
        ->and(array_unique(array_values($ports)))->toHaveCount(count($ports));

    foreach (config('ops.reserved_foreign_ports') as $foreign) {
        expect($ports)->not->toContain($foreign);
    }
});

it('keeps the port values in .env.example aligned with the port table', function () {
    $example = ProjectFiles::read('.env.example');
    $ports = config('ops.ports');

    expect($example)
        ->toContain('SERVER_PORT='.$ports['app'])
        ->toContain('VITE_PORT='.$ports['vite'])
        ->toContain('REVERB_PORT='.$ports['reverb'])
        ->toContain(':'.$ports['meilisearch']);

    foreach (ProjectFiles::envExample() as $key => $value) {
        if (preg_match('/(PORT|HOST|URL)$/', $key) === 1) {
            foreach (config('ops.reserved_foreign_ports') as $foreign) {
                expect(preg_match('/(?<!\d)'.$foreign.'(?!\d)/', $value))->toBe(0, "Başka bir ürüne ait port: {$key}");
            }
        }
    }
});

it('requires PHP 8.5 and defines the quality scripts', function () {
    $composer = json_decode(ProjectFiles::read('composer.json'), true, flags: JSON_THROW_ON_ERROR);

    expect($composer['require']['php'])->toBe('^8.5')
        ->and($composer['scripts'])->toHaveKeys(['test', 'lint', 'analyse', 'hygiene', 'ci']);
});

it('reads the application version from a single VERSION file', function () {
    $version = trim(ProjectFiles::read('VERSION'));

    expect($version)->toMatch('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/')
        ->and(config('version.current'))->toBe($version);
});

it('keeps the README a short pointer with the required sections', function () {
    $readme = ProjectFiles::read('README.md');

    expect(substr_count($readme, "\n"))->toBeLessThanOrEqual(120)
        ->and($readme)->toContain('1113')
        ->and($readme)->toContain('## Hızlı Başlangıç')
        ->and($readme)->toContain('## Dağıtım')
        ->and($readme)->toContain('## Güvenlik')
        ->and($readme)->not->toContain('laravel.com/docs');
});
