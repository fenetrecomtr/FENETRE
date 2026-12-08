<?php

use Tests\Support\ProjectFiles;

/*
| Marka, alan adı ve iletişim bilgisi kodda sabitlenmez (kural 8): değerler ayardan ve ortamdan gelir.
| Yasak kökler proje klasörünün adından türetilir (kodda literal tutulmaz) ve `OPS_FORBIDDEN_LITERALS`
| ortam değişkeniyle genişletilebilir. Yalnızca ayar varsayılanları ve tohumlayıcılar istisnadır.
*/

/** Marka literali taşımasına izin verilen dizinler (ayar varsayılanları ve tohumlayıcılar). */
function archBrandExceptions(): array
{
    return ['database/settings', 'database/seeders'];
}

/** Yasak marka/alan adı kökleri: klasör adı ve ilk etiketi + ortamdan gelenler. */
function archForbiddenBrandTokens(): array
{
    $folder = strtolower(basename(base_path()));
    $tokens = [$folder, explode('.', $folder)[0], ...config('ops.hygiene.forbidden_literals', [])];

    return array_values(array_unique(array_filter(array_map('strtolower', $tokens), fn (string $token): bool => strlen($token) >= 4)));
}

/** Tarama kapsamı: kod, görünümler, betikler, stiller, dil dosyaları; istisna dizinleri hariç. */
function archBrandScanFiles(): array
{
    return array_values(array_filter(
        [
            ...ProjectFiles::sources(['php', 'js', 'css', 'json']),
            ...ProjectFiles::in(['resources'], ['php', 'svg', 'html']),
            'composer.json', 'package.json', 'vite.config.js',
        ],
        fn (string $file): bool => ! ProjectFiles::under($file, archBrandExceptions()),
    ));
}

it('derives at least one forbidden brand token from the project folder', function () {
    expect(archForbiddenBrandTokens())->not->toBeEmpty();
});

it('hardcodes no brand or domain name in code, views, styles or language files', function () {
    $tokens = archForbiddenBrandTokens();

    foreach (archBrandScanFiles() as $file) {
        $source = strtolower(ProjectFiles::read($file));

        foreach ($tokens as $token) {
            expect(str_contains($source, $token))->toBeFalse("Marka/alan adı literali \"{$token}\": {$file}");
        }
    }
});

it('hardcodes no e-mail address outside reserved example domains', function () {
    $pattern = '/[A-Za-z0-9._%+-]+@([A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)+)/';
    $reserved = '/(^|\.)(example\.(com|org|net)|example|test|invalid|localhost)$/i';

    foreach (archBrandScanFiles() as $file) {
        preg_match_all($pattern, ProjectFiles::read($file), $matches);

        foreach ($matches[1] as $domain) {
            expect(preg_match($reserved, $domain))->toBe(1, "E-posta literali (@{$domain}): {$file}");
        }
    }
});

it('hardcodes no real telephone number', function () {
    $placeholders = ['+905000000000'];
    $pattern = '/(?<![\w.\/-])(\+\d{10,15})(?!\d)/';

    // Fabrikalar uydurma test verisi üretir; dil dosyaları alan ipuçlarında örnek numara gösterir.
    $files = array_filter(archBrandScanFiles(), fn (string $file): bool => ! ProjectFiles::under($file, ['database/factories', 'lang']));

    foreach ($files as $file) {
        preg_match_all($pattern, ProjectFiles::read($file), $matches);

        foreach ($matches[1] as $number) {
            expect(in_array($number, $placeholders, true))->toBeTrue("Telefon literali ({$number}): {$file}");
        }
    }
});

it('limits brand exceptions to settings and seeders', function () {
    expect(archBrandExceptions())->toBe(['database/settings', 'database/seeders']);
});
