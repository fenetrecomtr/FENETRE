<?php

use Tests\Support\ProjectFiles;

/*
| Tarama kapsamı sözleşmesi: yasak yığın, marka literali, emoji ve ERP izolasyonu testlerinin YENİ kodu da taradığını doğrular.
| Mevcut testlerin taradığı kaynak kümesi (`ProjectFiles::sources`) proje kökünün tüm kod dizinlerini kapsamıyorsa (dağıtım, uçtan uca
| test, betik dizinleri), boşluk burada ek taramayla kapatılır; böylece yeni klasör eklemek hijyen kapılarını atlatmaz.
*/

/** Mevcut hijyen testleri. */
const SCAN_COVERAGE_ARCH_TESTS = ['ForbiddenStackTest', 'NoBrandLiteralsTest', 'NoEmojiTest', 'ErpIsolationTest'];

/** Mevcut testlerin kapsamadığı, ama kod/betik taşıyan kök dizin ve dosyalar (ek taramanın hedefi). */
const SCAN_COVERAGE_EXTRA_ROOTS = ['deploy', 'e2e', 'public/boot', 'public/errors'];

const SCAN_COVERAGE_EXTRA_FILES = ['playwright.config.js'];

/** Test çalıştırmasının ürettiği (kaynak olmayan) çıktı dizin adları: yolun herhangi bir bileşeni bunlardan biriyse taranmaz. */
const SCAN_COVERAGE_GENERATED = ['report', 'results', 'test-results', '.auth', '.run'];

/** Marka kökleri: proje klasörünün adı ve ilk etiketi + ortamdan gelen ek yasaklılar (kodda literal yok). */
function scanCoverageBrandTokens(): array
{
    $folder = strtolower(basename(base_path()));
    $tokens = [$folder, explode('.', $folder)[0], ...config('ops.hygiene.forbidden_literals', [])];

    return array_values(array_unique(array_filter(array_map('strtolower', $tokens), fn (string $token): bool => strlen($token) >= 4)));
}

/**
 * Ek taramaya giren dosyalar (ikili/medya dosyaları hariç).
 *
 * @return list<string>
 */
function scanCoverageExtraFiles(): array
{
    $files = [
        ...ProjectFiles::in(SCAN_COVERAGE_EXTRA_ROOTS, ['php', 'js', 'mjs', 'cjs', 'css', 'json', 'sh', 'conf', 'ini', 'yml', 'yaml', 'example', 'service', 'cron', 'txt']),
        ...array_filter(SCAN_COVERAGE_EXTRA_FILES, fn (string $file): bool => is_file(base_path($file))),
    ];

    // Uzantısız betikler (cron, nginx, supervisor yapılandırmaları) de taranır.
    foreach (ProjectFiles::in(SCAN_COVERAGE_EXTRA_ROOTS) as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === '' && ! in_array($file, $files, true)) {
            $files[] = $file;
        }
    }

    // `lang/vendor` (Filament çeviri geçersiz kılmaları) proje dosyasıdır; ortak tarayıcı `vendor` adlı her dizini dışladığı için burada taranır.
    $files = [...$files, ...scanCoverageLangVendorFiles()];

    return array_values(array_filter(array_unique($files), fn (string $file): bool => array_intersect(explode('/', $file), SCAN_COVERAGE_GENERATED) === []));
}

/**
 * `lang/vendor` altındaki PHP dosyaları (ortak tarayıcının atladığı dizin).
 *
 * @return list<string>
 */
function scanCoverageLangVendorFiles(): array
{
    if (! is_dir(base_path('lang/vendor'))) {
        return [];
    }

    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('lang/vendor'), FilesystemIterator::SKIP_DOTS)) as $file) {
        $files[] = ltrim(substr($file->getPathname(), strlen(base_path())), '/');
    }

    sort($files);

    return $files;
}

it('keeps the four hygiene tests on the shared project scanner covering the application directories', function (string $test) {
    $path = base_path("tests/Architecture/{$test}.php");
    $source = (string) file_get_contents($path);

    expect(is_file($path))->toBeTrue()
        ->and($source)->toContain('ProjectFiles::')
        ->and(str_contains($source, 'ProjectFiles::sources(') || str_contains($source, "ProjectFiles::in(['app'") || str_contains($source, "'app', 'resources'"))->toBeTrue("{$test}: kaynak dizinleri taranmıyor");
})->with(SCAN_COVERAGE_ARCH_TESTS);

it('scans every application, route, config and view directory through the shared scanner', function () {
    $scanned = ProjectFiles::sources(['php', 'js', 'css']);
    $roots = ['app', 'config', 'database', 'routes', 'resources', 'lang'];
    $uncovered = [];

    foreach ($roots as $root) {
        foreach (glob(base_path($root).'/*', GLOB_ONLYDIR) ?: [] as $directory) {
            // `vendor` adlı dizinler ortak tarayıcıdan bilerek dışlanır; `lang/vendor` ek taramayla kapatılır (aşağıda).
            if (basename($directory) === 'vendor') {
                continue;
            }

            // Ham dosya sistemi listesi (tarayıcının dışlamalarından bağımsız): her kod dosyası taranan kümede olmalı.
            $relative = $root.'/'.basename($directory);
            $rawFiles = [];

            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
                $path = ltrim(substr($file->getPathname(), strlen(base_path())), '/');

                if (in_array($file->getExtension(), ['php', 'js', 'css'], true) && ! str_contains($path, '/vendor/')) {
                    $rawFiles[] = $path;
                }
            }

            if (array_diff($rawFiles, $scanned) !== []) {
                $uncovered[] = $relative;
            }
        }
    }

    expect($uncovered)->toBe([], 'Hijyen taramasının dışında kalan kod dizinleri');
});

it('scans the language vendor overrides that the shared scanner skips', function () {
    expect(ProjectFiles::in(['lang'], ['php']))->not->toContain(...array_slice(scanCoverageLangVendorFiles(), 0, 1))
        ->and(scanCoverageExtraFiles())->toContain(...array_slice(scanCoverageLangVendorFiles(), 0, 1));
})->skip(fn () => scanCoverageLangVendorFiles() === [], 'lang/vendor yok.');

it('knows every top-level directory that carries code and either scans it or lists it as extra', function () {
    $scannedByShared = ['app', 'config', 'database', 'routes', 'resources', 'lang', 'bootstrap'];
    $knownOutside = ['vendor', 'node_modules', 'storage', 'public', 'tests', 'bootstrap'];
    $unknown = [];

    foreach (glob(base_path('*'), GLOB_ONLYDIR) ?: [] as $directory) {
        $name = basename($directory);

        if (in_array($name, [...$scannedByShared, ...$knownOutside, ...SCAN_COVERAGE_EXTRA_ROOTS], true)) {
            continue;
        }

        if (ProjectFiles::in([$name], ['php', 'js', 'css', 'sh']) !== []) {
            $unknown[] = $name;
        }
    }

    expect($unknown)->toBe([], 'Hiçbir hijyen testinin taramadığı yeni kod dizini: ek taramaya (SCAN_COVERAGE_EXTRA_ROOTS) eklenmeli');
});

it('hardcodes no brand or domain literal in the deploy, end-to-end and language override directories', function () {
    $offenders = [];

    foreach (scanCoverageExtraFiles() as $file) {
        $source = strtolower(ProjectFiles::read($file));

        foreach (scanCoverageBrandTokens() as $token) {
            if (str_contains($source, $token)) {
                $offenders[] = "{$file} ({$token})";
            }
        }
    }

    expect($offenders)->toBe([], 'Marka/alan adı literali');
});

it('contains no emoji or pictographic symbol in the deploy, end-to-end and language override directories', function () {
    $pattern = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{25A0}-\x{25FF}\x{FE0F}\x{200D}\x{20E3}]/u';
    $offenders = [];

    foreach (scanCoverageExtraFiles() as $file) {
        if (preg_match($pattern, ProjectFiles::read($file)) === 1) {
            $offenders[] = $file;
        }
    }

    expect($offenders)->toBe([]);
});

it('keeps forbidden frameworks and TypeScript out of every directory, including deploy and end-to-end', function () {
    expect(ProjectFiles::in([''], ['vue', 'jsx', 'tsx', 'ts', 'mts', 'cts', 'svelte']))->toBe([]);

    $imports = '/(?:from|require\()\s*[\'"](?:vue|react|react-dom|svelte|jquery|bootstrap|@inertiajs\/[\w-]+|@vue\/[\w-]+)[\'"]/';
    $offenders = [];

    foreach (scanCoverageExtraFiles() as $file) {
        if (preg_match($imports, ProjectFiles::read($file)) === 1) {
            $offenders[] = $file;
        }
    }

    expect($offenders)->toBe([]);
});

it('keeps the contract and architecture test code free of ERP code, namespaces and paths', function () {
    $patterns = [
        'ERP modül ad alanı' => '/^\s*use\s+Modules\\\\/m',
        'ERP dosyası yükleme' => '/\b(?:require|include)(?:_once)?\b[^;]*(?:modules\/Core|\.\.\/(?!\.\.))/',
        'ERP veritabanı' => '/testerpcrm|erpcrmprod/i',
    ];

    foreach (ProjectFiles::in(['tests/Contract', 'tests/Fixtures'], ['php', 'json']) as $file) {
        foreach ($patterns as $label => $pattern) {
            expect(preg_match($pattern, ProjectFiles::read($file)))->toBe(0, "{$label}: {$file}");
        }
    }
});

it('keeps the contract test code free of key material: no private or public PEM blocks in files', function () {
    foreach (ProjectFiles::in(['tests/Contract', 'tests/Fixtures'], ['php', 'json']) as $file) {
        expect(ProjectFiles::read($file))
            ->not->toMatch('/-----BEGIN (?:RSA |ENCRYPTED |EC )?PRIVATE KEY-----/')
            ->not->toMatch('/-----BEGIN PUBLIC KEY-----/');
    }
});
