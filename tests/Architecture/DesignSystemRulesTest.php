<?php

use Tests\Support\ProjectFiles;

/*
| Tasarım sisteminin mekanik kuralları: tanımsız değişken, ürün görünümlerinde uydurma renk, satır içi varyant listesi, sayfa
| dosyalarında bileşen görünümü, örneği olmayan ortak kalıp ve gerekçesiz eş aralıklı yazı. Her kural kendi olumsuz örneğiyle sınanır.
| Renk adı, karışım yüzdesi, kontrast matrisi ve token okunurluğu `DesignTokenTest` içindedir.
*/

/**
 * Ürün görünümü dizinleri: tasarım sistemini tüketen yüzeyler (yönetim paneli dışarıda). Dizin düzeyinde tam kapsama
 * (görünüm dosyası düzeyinde ve yeni dizinleri kendiliğinden yakalayan tarama `DesignSystemAdoptionTest`'tedir).
 */
const DS_PRODUCT_VIEWS = [
    'resources/views/site', 'resources/views/billing', 'resources/views/support', 'resources/views/status',
    'resources/views/livewire', 'resources/views/errors', 'resources/views/accounts', 'resources/views/comms', 'resources/views/seo',
];

/** Betiğin çalışma anında yazdığı değişkenler (ölçüm ve konum); stil yalnız okur. */
const DS_SCRIPT_WRITTEN = ['--ui-anchor-width', '--ui-available-height', '--ui-consent-block', '--ui-hint-shift', '--ui-install-block', '--ui-left', '--ui-top'];

/** Eş aralıklı yazıyı kullanabilen stil dosyaları: kod ve tuş, kod bloğu, anahtar kalıbı ve katalog. */
const DS_MONO_FILES = [
    'resources/css/ds/tokens.css', 'resources/css/ds/base.css', 'resources/css/ds/components/data.css',
    'resources/css/ds/components/patterns.css', 'resources/css/ds/components/styleguide.css',
];

/** Yorumları çıkarılmış kaynak. */
function ruleSource(string $file): string
{
    return (string) preg_replace(['#/\*.*?\*/#s', '#\{\{--.*?--\}\}#s'], '', ProjectFiles::read($file));
}

/** @return list<string> Panel dışındaki stil, görünüm ve betik dosyaları. */
function ruleFiles(): array
{
    return array_values(array_filter(
        [
            ...ProjectFiles::in(['resources/css'], ['css']),
            ...ProjectFiles::in(['resources/views'], ['php']),
            ...ProjectFiles::in(['resources/js'], ['js']),
        ],
        fn (string $file): bool => preg_match('#^resources/(css/filament|views/filament|views/panel|js/panel|js/pwa)#', $file) !== 1,
    ));
}

/**
 * Okunduğu hâlde hiçbir stil ya da görünümde tanımlanmayan değişkenler. Yedek değerli okuma (`var(--x, y)`) bileşenin isteğe
 * bağlı ayar noktasıdır ve tanım gerektirmez.
 *
 * @param  array<string, string>  $sources  dosya => içerik
 * @return list<string>
 */
function dsUndefinedVariables(array $sources, array $written = []): array
{
    $defined = array_fill_keys($written, true);
    $read = [];

    foreach ($sources as $file => $source) {
        if (! str_ends_with($file, '.js')) {
            preg_match_all('/(?<![\w-])(--[a-zA-Z][\w-]*)\s*:|@property\s+(--[\w-]+)/', $source, $declarations);

            foreach ([...$declarations[1], ...$declarations[2]] as $name) {
                $defined[$name] = true;
            }
        }

        preg_match_all('/var\(\s*(--[a-zA-Z][\w-]*)\s*\)/', $source, $reads);

        foreach ($reads[1] as $name) {
            $read[$name] = true;
        }
    }

    $missing = array_keys(array_diff_key($read, $defined));
    sort($missing);

    return $missing;
}

/**
 * Görünümdeki, token dosyasında karşılığı olmayan renkler (HTML sayısal karakter başvuruları renk değildir).
 *
 * @param  list<string>  $palette  token dosyasındaki hex değerleri (küçük harf, altı hane)
 * @return list<string>
 */
function dsForeignColors(string $source, array $palette): array
{
    preg_match_all('/(?<!&)#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b|\b(?:rgba?|hsla?|oklch|oklab)\(|(?<![\w-])(?:text|bg|border|fill|stroke)-(?:white|black)(?![\w-])|(?:color|background)\s*:\s*(?:white|black)\b/', $source, $matches);

    return array_values(array_filter($matches[0], function (string $color) use ($palette): bool {
        if (! str_starts_with($color, '#')) {
            return true;
        }

        $hex = strtolower(substr($color, 1));
        $hex = strlen($hex) === 3 ? $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2] : $hex;

        return ! in_array('#'.$hex, $palette, true);
    }));
}

/** Bileşen görünümünde elle yazılmış seçenek listesi (seçenekler `…Variants` sınıflarında tek yerde durur). */
function dsInlineVariantList(string $source): bool
{
    return preg_match('/in_array\(\s*\$(?:variant|size|tone|layout|width|spacing|align|orientation|position|side|placement|mode)\b\s*,\s*\[/', $source) === 1;
}

/**
 * Sayfa stil dosyasında bileşen görünümü tanımlayan bildirimler (sayfa dosyası yalnız yerleşim yazar).
 *
 * @return list<string>
 */
function dsPageAppearance(string $css): array
{
    preg_match_all('/(?:^|[;{]\s*)(color|background(?:-color)?|border(?:-color|-radius)?|box-shadow|fill|stroke|font(?:-family|-size|-weight)?|line-height|letter-spacing|text-transform|text-decoration(?:-line|-color)?|opacity|transition(?:-[a-z]+)?|animation(?:-[a-z]+)?|visibility|filter|cursor|outline(?:-[a-z]+)?|z-index)\s*:|(@apply\s+(?:type-|text-|font-|bg-|border|shadow|rounded))|(@keyframes)\b/m', $css, $matches, PREG_SET_ORDER);

    return array_map(fn (array $match): string => ($match[1] ?? '') !== '' ? $match[1] : (($match[2] ?? '') !== '' ? $match[2] : $match[3]), $matches);
}

/** @return list<string> Ortak kalıp dosyasının tanımladığı, görünüm kataloğunda ve bileşenlerde geçmeyen `ui-*` sınıfları. */
function dsPatternsWithoutSpecimen(string $css, string $views): array
{
    preg_match_all('/\.(ui-[a-z0-9-]+)/', $css, $classes);

    return array_values(array_filter(
        array_unique($classes[1]),
        fn (string $class): bool => preg_match('/(?<![\w-])'.preg_quote($class, '/').'(?![\w-])/', $views) !== 1,
    ));
}

it('defines every custom property it reads, apart from the ones scripts measure', function (): void {
    $sources = [];

    foreach (ruleFiles() as $file) {
        $sources[$file] = ruleSource($file);
    }

    expect(dsUndefinedVariables($sources, DS_SCRIPT_WRITTEN))->toBe([]);

    $scripts = implode("\n", array_map(ProjectFiles::read(...), ProjectFiles::in(['resources/js/ds'], ['js'])));

    foreach (DS_SCRIPT_WRITTEN as $name) {
        expect($scripts)->toContain($name);
    }
});

it('detects an undefined custom property (rule self-check)', function (): void {
    expect(dsUndefinedVariables(['a.css' => ':root { --known: 1; } .a { top: var(--known); left: var(--ghost); gap: var(--optional, 0); }']))->toBe(['--ghost'])
        ->and(dsUndefinedVariables(['a.css' => '.a { left: var(--measured); }'], ['--measured']))->toBe([]);
});

it('writes no colour of its own in product views or page stylesheets', function (): void {
    preg_match_all('/#[0-9a-fA-F]{6}\b/', ruleSource('resources/css/ds/tokens.css'), $hex);
    $palette = array_values(array_unique(array_map(strtolower(...), $hex[0])));

    // Tek başına yazdırılan fatura belgesi ve tarayıcı çubuğu rengi değişken okuyamaz; yalnız palette bulunan değerleri yazabilir.
    $files = [...ProjectFiles::in(DS_PRODUCT_VIEWS, ['php']), ...ProjectFiles::in(['resources/css/entries'], ['css'])];

    foreach ($files as $file) {
        expect(dsForeignColors(ruleSource($file), $palette))->toBe([], "Palet dışı renk: {$file}");
    }

    $standalone = ['resources/views/billing/invoices/document.blade.php', 'resources/views/errors/layout.blade.php', 'resources/views/errors/static.blade.php'];

    foreach (array_diff($files, $standalone) as $file) {
        expect(preg_match('/(?<!&)#[0-9a-fA-F]{6}\b/', ruleSource($file)))->toBe(0, "Ham renk (token değişkeni okunmalı): {$file}");
    }
});

it('detects a foreign colour (rule self-check)', function (): void {
    expect(dsForeignColors('<p class="text-white" style="color: #abcdef">&#8211; #fff', ['#ffffff']))->toBe(['text-white', '#abcdef'])
        ->and(dsForeignColors('a { background: rgb(0 0 0); }', []))->toBe(['rgb(']);
});

it('keeps variant lists out of component views', function (): void {
    foreach (ProjectFiles::in(['resources/views/components/ui'], ['php']) as $file) {
        expect(dsInlineVariantList(ruleSource($file)))->toBeFalse("Satır içi seçenek listesi: {$file}");
    }
});

it('detects an inline variant list (rule self-check)', function (): void {
    expect(dsInlineVariantList("\$variant = in_array(\$variant, ['a', 'b'], true) ? \$variant : 'a';"))->toBeTrue()
        ->and(dsInlineVariantList("\$plain = in_array(\$marker, ['disc'], true);"))->toBeFalse();
});

it('leaves appearance to the design system: page stylesheets only lay out', function (): void {
    // Kara liste: DS paketleri dışındaki her giriş dosyası (yeni `entries/*.css` kendiliğinden kapsanır).
    $pages = array_filter(ProjectFiles::in(['resources/css/entries'], ['css']), fn (string $file): bool => ! in_array(basename($file), ['ds.css', 'ds-styleguide.css'], true));

    expect($pages)->not->toBeEmpty();

    foreach ($pages as $file) {
        $css = ruleSource($file);

        expect(dsPageAppearance($css))->toBe([], "Sayfa dosyasında görünüm bildirimi: {$file}")
            ->and(preg_match('/^\s*\.ui-[a-z0-9-]+\s*\{/m', $css))->toBe(0, "Sayfa dosyasında yeni ui-* kalıbı (tasarım sistemine yazılır): {$file}");
    }
});

it('detects appearance in a page stylesheet (rule self-check)', function (): void {
    expect(dsPageAppearance('.a { display: grid; color: red; @apply type-meta; }'))->toBe(['color', '@apply type-'])
        ->and(dsPageAppearance('.a { opacity: .5; transition: opacity 1s; animation: x 1s; } @keyframes x { from { visibility: hidden; } }'))->toBe(['opacity', 'transition', 'animation', '@keyframes', 'visibility'])
        ->and(dsPageAppearance(".a {\n    font-weight: 600;\n    gap: 1px;\n}"))->toBe(['font-weight'])
        ->and(dsPageAppearance('.a { display: grid; text-align: center; border-collapse: collapse; }'))->toBe([]);
});

it('shows every shared pattern class in the catalog or a component', function (): void {
    $views = implode("\n", array_map(ruleSource(...), ProjectFiles::in(['resources/views/ds/styleguide', 'resources/views/components/ui'], ['php'])));

    expect(dsPatternsWithoutSpecimen(ruleSource('resources/css/ds/components/patterns.css'), $views))->toBe([]);
});

it('detects a pattern without a specimen (rule self-check)', function (): void {
    expect(dsPatternsWithoutSpecimen('.ui-shown { } .ui-hidden-pattern:hover { }', '<p class="ui-shown">'))->toBe(['ui-hidden-pattern']);
});

it('uses the monospaced face only where text is code or a key', function (): void {
    $mono = '/var\(--font-mono\)|(?<![\w-])font-mono(?![\w-])/';

    expect(preg_match($mono, 'class="font-mono"'))->toBe(1)
        ->and(preg_match($mono, '--font-monogram: 1;'))->toBe(0);

    $files = [
        ...array_diff(ProjectFiles::in(['resources/css/ds', 'resources/css/entries'], ['css']), DS_MONO_FILES),
        ...ProjectFiles::in([...DS_PRODUCT_VIEWS, 'resources/views/components/ui'], ['php']),
    ];

    foreach ($files as $file) {
        expect(preg_match($mono, ruleSource($file)))->toBe(0, "İzin listesi dışında eş aralıklı yazı: {$file}");
    }
});
