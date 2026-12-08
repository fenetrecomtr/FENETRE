<?php

use Tests\Support\ProjectFiles;

/*
| ERP/CRM izolasyonu (kural 2, 11): ERP ile aynı makinede yaşar ama kod, ayar veya veritabanı paylaşmaz.
| Uyum yalnızca HTTP sözleşmesi üzerindendir; ERP kodu bu projeye alınmaz.
*/

/** ERP kodunun varlığına işaret eden desenler (ad alanı, yol, veritabanı adı). */
const ARCH_ERP_PATTERNS = [
    'ERP modül ad alanı' => '/(?<![\\w\\\\])Modules\\\\[A-Z][A-Za-z]+\\\\/',
    'ERP proje yolu' => '#/Desktop/fenetre/fenetre(?!\.com\.tr)(?![\w.])#',
    'ERP kardeş dizin' => '#\.\./fenetre(?!\.com\.tr)(?![\w.])#',
    'ERP veritabanı' => '/testerpcrm|erpcrmprod/i',
    'ERP modül paketi' => '/nwidart\/laravel-modules/',
];

it('has no ERP namespace, path or database reference in the source files', function () {
    $files = [
        ...ProjectFiles::sources(['php', 'js', 'css', 'json']),
        ...ProjectFiles::in(['resources/views'], ['php']),
        'composer.json', 'package.json', '.env.example', 'phpunit.xml', 'phpstan.neon', 'vite.config.js',
    ];

    foreach ($files as $file) {
        $source = ProjectFiles::read($file);

        foreach (ARCH_ERP_PATTERNS as $label => $pattern) {
            expect(preg_match($pattern, $source))->toBe(0, "{$label} bulundu: {$file}");
        }
    }
});

it('does not link to any local directory through composer or npm', function () {
    $composer = json_decode(ProjectFiles::read('composer.json'), true, flags: JSON_THROW_ON_ERROR);

    foreach ($composer['repositories'] ?? [] as $repository) {
        expect($repository['type'])->not->toBe('path');
    }

    $lock = ProjectFiles::read('composer.lock');
    expect($lock)->not->toContain('"type": "path"')->not->toContain('"symlink": true');

    $package = ProjectFiles::read('package.json');
    expect($package)->not->toMatch('/"(file|link):/');
});

it('keeps application code and the autoloader inside this project', function () {
    $composer = json_decode(ProjectFiles::read('composer.json'), true, flags: JSON_THROW_ON_ERROR);

    foreach (['autoload', 'autoload-dev'] as $section) {
        foreach ($composer[$section]['psr-4'] ?? [] as $path) {
            foreach ((array) $path as $directory) {
                expect($directory)->not->toStartWith('/')->not->toContain('..');
            }
        }
    }
});

it('does not read the ERP environment files', function () {
    foreach (ProjectFiles::sources(['php']) as $file) {
        expect(ProjectFiles::read($file))->not->toMatch('#\.\./[\w.-]+/\.env#', $file);
    }
});
