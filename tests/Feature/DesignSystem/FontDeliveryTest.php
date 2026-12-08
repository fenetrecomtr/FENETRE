<?php

use App\Site\Pwa\SiteServiceWorker;
use App\Support\DesignSystem\FontFiles;
use Tests\Support\ProjectFiles;

/* Yazı tipi teslimi: sürümlü yol, ağırlık başına tek dosya, var olan adlar, en çok iki ön yükleme ve bir yıllık değişmez önbellek. */

/** @return list<string> Kaynakta adı geçen self-host yazı tipi yolları. */
function referencedFonts(string $file): array
{
    preg_match_all('#/fonts/geist/[A-Za-z0-9/_.-]+\.woff2#', ProjectFiles::read($file), $matches);

    return array_values(array_unique($matches[0]));
}

it('ships exactly the weight files the stylesheets, the preloads and the worker name', function (string $source) {
    expect(referencedFonts($source))->toEqualCanonicalizing(FontFiles::ALL);
})->with(['resources/css/ds/fonts.css', 'public/errors/errors.css']);

it('points every font name at an existing file and keeps the license beside them', function () {
    foreach (FontFiles::ALL as $path) {
        expect(is_file(public_path($path)))->toBeTrue($path);
    }

    $files = glob(public_path('fonts/geist/v1/*.woff2')) ?: [];

    expect($files)->toHaveCount(count(FontFiles::ALL))
        ->and(is_file(public_path('fonts/geist/OFL.txt')))->toBeTrue();
});

it('preloads at most two weights and keeps every weight in the offline shell', function () {
    $shell = (new ReflectionClassConstant(SiteServiceWorker::class, 'SHELL_FILES'))->getValue();

    expect(count(FontFiles::PRELOAD))->toBeLessThanOrEqual(2)
        ->and(array_diff(FontFiles::PRELOAD, FontFiles::ALL))->toBe([])
        ->and(array_diff(FontFiles::ALL, $shell))->toBe([]);

    foreach ($shell as $path) {
        expect(is_file(public_path($path)))->toBeTrue("Servis işçisi kabuğunda olmayan dosya: {$path}");
    }
});

it('has one face per weight and a metric fallback for each', function () {
    $css = ProjectFiles::read('resources/css/ds/fonts.css');

    foreach (['400', '500', '600'] as $weight) {
        expect(preg_match_all("/font-family: \"Geist\";[^}]*font-weight: {$weight};/s", $css))->toBe(1)
            ->and(preg_match_all("/font-family: \"Geist Fallback\";[^}]*font-weight: {$weight};[^}]*size-adjust/s", $css))->toBe(1);
    }

    expect($css)->toContain('Liberation Sans')->not->toContain('font-weight: 700');
});

it('serves the versioned font path as immutable for a year', function () {
    preg_match('#location \^~ /fonts/geist/ \{(.*?)\}#s', ProjectFiles::read('deploy/nginx/site.conf.example'), $block);

    expect($block[1] ?? '')->toContain('max-age=31536000, immutable');
});
