<?php

use Tests\Support\ProjectFiles;

/*
| Klasör temizliği (kural 1, 9, 12): proje klasöründe yalnızca Laravel projesi ve çalışması için gereken dosyalar
| bulunur. Yönetim/not/plan dosyaları ana dizindedir; dağınık .md, not ve çöp dosyası yoktur.
*/

it('keeps markdown files to the router README and the AI agent guides at the project root', function () {
    $allowed = config('ops.hygiene.allowed_markdown');

    // `vendor`, `node_modules` ve `.claude` taramadan dışlanır; kalan her .md dosyası denetlenir.
    $markdown = ProjectFiles::in([''], ['md', 'mdx', 'markdown']);

    expect(array_values(array_diff($markdown, $allowed)))->toBe([], 'Dağınık .md dosyaları');
    expect(file_exists(base_path('README.md')))->toBeTrue();
});

it('has no management directories inside the project', function () {
    foreach (config('ops.hygiene.forbidden_directories') as $directory) {
        expect(is_dir(base_path($directory)))->toBeFalse("Yönetim dizini proje içinde olamaz: {$directory}");
    }
});

it('contains no stray notes, backups or dump files', function () {
    $files = ProjectFiles::in([''], ['bak', 'orig', 'rej', 'swp', 'swo', 'tmp', 'sql', 'dump', 'txt']);
    // Çalışma zamanı/genel dizinler ve yazı tipi lisans metinleri (OFL.txt gibi) dışarıda kalır.
    $files = array_filter($files, fn (string $file): bool => ! ProjectFiles::under($file, ['storage', 'public']) && ! in_array(basename($file), ['OFL.txt', 'LICENSE.txt'], true));

    expect(array_values($files))->toBe([]);

    foreach (ProjectFiles::rootFiles() as $file) {
        expect($file)->not->toEndWith('~')->not->toBe('Thumbs.db');
    }
});

it('keeps development artifacts out of the public directory', function () {
    // `hot` / `hot.off`: Vite geliştirme sunucusunun işaret dosyası (canlıda tüm sayfaları kapalı sunucuya yönlendirir).
    $forbidden = '/(^|\/)(phpinfo|info|test|adminer)\.php$|\.(sql|bak|map)$|(^|\/)\.env|(^|\/)hot(\..*)?$/';

    foreach (ProjectFiles::in(['public']) as $file) {
        expect(preg_match($forbidden, $file))->toBe(0, "Public dizininde olmaması gereken dosya: {$file}");
    }
});

// Derleme çıktısı (`public/build`) ortak tarayıcıdan dışlandığı için kaynak haritaları ayrıca aranır.
it('ships no source maps in the build output', function () {
    expect(glob(public_path('build/{,*/}*.map'), GLOB_BRACE) ?: [])->toBe([]);
});

it('has a single Laravel application and no nested installation', function () {
    $composerFiles = ProjectFiles::in([''], ['json']);
    $nested = array_filter($composerFiles, fn (string $file): bool => basename($file) === 'composer.json' && $file !== 'composer.json');

    expect(array_values($nested))->toBe([]);

    // `laravel-new` gibi ara klasör ya da proje klasörünün kendi adıyla iç içe kopya olmamalıdır.
    foreach (['laravel', 'laravel-new', basename(base_path())] as $directory) {
        expect(is_dir(base_path($directory)))->toBeFalse("Ara klasör bulundu: {$directory}");
    }
});
