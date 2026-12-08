<?php

use Tests\Support\ProjectFiles;

/*
| Yasak teknoloji ve paketler (kural 10): stack %100 Tallstack'tir (PHP + Blade + Livewire + Alpine + Tailwind).
| Rakip panel, çok kiracılı paket, starter kit, SPA çerçevesi ve TypeScript bulunamaz.
*/

/** Yasak Composer paketleri (ad önekleri; tam ad ya da `vendor/` öneki). */
const ARCH_FORBIDDEN_COMPOSER = [
    'inertiajs/', 'livewire/flux', 'laravel/breeze', 'laravel/jetstream', 'laravel/ui', 'laravel/fortify',
    'laravel/nova', 'backpack/', 'orchid/', 'laravel/passport', 'dingo/api', 'nuwave/lighthouse',
    'laravel/cashier', 'laravel/socialite', 'stancl/tenancy', 'spatie/laravel-multitenancy',
    'spatie/laravel-permission', 'bezhansalleh/filament-shield', 'nwidart/', 'maatwebsite/excel',
    'laravel/telescope', 'laravel/pulse', 'laravel/horizon', 'sentry/', 'laravel/nightwatch',
];

/** Yasak npm paketleri (tam ad ya da önek). */
const ARCH_FORBIDDEN_NPM = [
    'vue', '@vue/', '@vitejs/plugin-vue', 'react', 'react-dom', '@vitejs/plugin-react', '@inertiajs/', 'svelte',
    'typescript', 'ts-node', '@types/', 'jquery', 'bootstrap', '@popperjs/', 'flux', 'vue-i18n',
];

it('has no forbidden composer package, direct or transitive', function () {
    $lock = json_decode(ProjectFiles::read('composer.lock'), true, flags: JSON_THROW_ON_ERROR);
    $names = array_column([...$lock['packages'], ...$lock['packages-dev']], 'name');

    foreach ($names as $name) {
        foreach (ARCH_FORBIDDEN_COMPOSER as $forbidden) {
            expect(str_starts_with($name, $forbidden))->toBeFalse("Yasak paket: {$name}");
        }
    }
});

it('declares no forbidden npm package', function () {
    $package = json_decode(ProjectFiles::read('package.json'), true, flags: JSON_THROW_ON_ERROR);
    $declared = array_keys([
        ...($package['dependencies'] ?? []),
        ...($package['devDependencies'] ?? []),
        ...($package['optionalDependencies'] ?? []),
    ]);

    foreach ($declared as $name) {
        foreach (ARCH_FORBIDDEN_NPM as $forbidden) {
            $matches = str_ends_with($forbidden, '/') ? str_starts_with($name, $forbidden) : $name === $forbidden;
            expect($matches)->toBeFalse("Yasak npm paketi: {$name}");
        }
    }
});

it('contains no Vue, React, Svelte or TypeScript source file', function () {
    $files = ProjectFiles::in(['app', 'resources', 'routes', 'database', 'public', 'config', 'bootstrap', 'lang', 'tests'], ['vue', 'jsx', 'tsx', 'ts', 'svelte', 'mts', 'cts']);

    expect($files)->toBe([]);

    foreach (['tsconfig.json', 'jsconfig.json', 'tailwind.config.ts', 'vite.config.ts'] as $file) {
        expect(file_exists(base_path($file)))->toBeFalse("TypeScript yapılandırması bulundu: {$file}");
    }
});

it('does not import a forbidden library in front-end sources', function () {
    $pattern = '/(?:from|import|require\()\s*[\'"](?:vue|react|react-dom|jquery|bootstrap|@inertiajs\/[\w-]+|svelte)(?:\/[^\'"]*)?[\'"]/';

    foreach (ProjectFiles::in(['resources', 'public/js'], ['js', 'mjs']) as $file) {
        expect(ProjectFiles::read($file))->not->toMatch($pattern, $file);
    }
});

it('does not use Inertia, Flux or jQuery in server-rendered code', function () {
    foreach (ProjectFiles::in(['app', 'routes', 'resources/views'], ['php']) as $file) {
        $source = ProjectFiles::read($file);

        expect($source)
            ->not->toMatch('/\bInertia::|Inertia\\\\|<flux:|Flux::|@inertia\b/', $file)
            ->not->toMatch('/jquery(?:\.min)?\.js|\$\(\s*document\s*\)\.ready|<link[^>]+bootstrap/i', $file);
    }
});
