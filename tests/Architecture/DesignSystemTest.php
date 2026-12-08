<?php

use Tests\Support\ProjectFiles;

/*
| Tasarım sistemi kuralları (resources/css/ds, resources/js/ds, resources/views/ds ve resources/views/components/ui):
| yalnız açık tema, her ekranda aynı ölçek (ekrana bağlı yazı boyutu yok), emoji yok ve her section'ın benzersiz kompozisyonu.
| Yorumlar taramadan çıkarılır: kuralı anlatan açıklama cümleleri ihlal sayılmaz.
*/

/** Emoji ve simge blokları (NoEmojiTest ile aynı kapsam; bu dosya tek başına da çalışabilsin diye ayrıca tanımlıdır). */
const DS_EMOJI_PATTERN = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{25A0}-\x{25FF}\x{FE0F}\x{200D}\x{20E3}]/u';

/** Tasarım sisteminin kaynak dosyaları (yoldan türeyen grup: css, js, blade). */
function dsFiles(array $extensions): array
{
    return ProjectFiles::in(['resources/css/ds', 'resources/css/entries', 'resources/js/ds', 'resources/js/entries', 'resources/views/ds', 'resources/views/components/ui'], $extensions);
}

/** Dosya içeriği; CSS/JS `/* *\/` ve Blade `{{-- --}}` yorumları çıkarılmış hâlde. */
function dsSource(string $file): string
{
    $source = ProjectFiles::read($file);

    return (string) preg_replace(['#/\*.*?\*/#s', '/\{\{--.*?--\}\}/s'], '', $source);
}

/**
 * CSS içindeki duyarlı at-kural gövdeleri (`@media`, `@container`, `@variant`): kırılıma bağlı bloklar.
 *
 * @return list<string>
 */
function dsResponsiveBlocks(string $css): array
{
    $blocks = [];

    preg_match_all('/@(?:media|container|variant)\b[^{;]*\{/', $css, $starts, PREG_OFFSET_CAPTURE);

    foreach ($starts[0] as [$header, $offset]) {
        $depth = 1;
        $position = $offset + strlen($header);
        $begin = $position;

        for ($length = strlen($css); $position < $length && $depth > 0; $position++) {
            $depth += match ($css[$position]) {
                '{' => 1,
                '}' => -1,
                default => 0,
            };
        }

        $blocks[] = substr($css, $begin, $position - $begin);
    }

    return $blocks;
}

it('has no dark theme variant, color-scheme media query or non-light color scheme', function () {
    foreach (dsFiles(['css', 'js', 'php']) as $file) {
        $source = dsSource($file);

        expect(preg_match('/\bdark:|prefers-color-scheme|@custom-variant\s+dark|\.dark\b/', $source))->toBe(0, "Koyu tema izi: {$file}");
        expect(preg_match('/color-scheme\s*:\s*+(?!light\s*[;}])/', $source))->toBe(0, "Açık dışı color-scheme: {$file}");
    }
});

it('does not bind font size to the screen (no vw/vh units, clamp() or responsive text sizes)', function () {
    foreach (dsFiles(['css']) as $file) {
        $source = dsSource($file);

        expect(preg_match('/font-size\s*:[^;{}]*\d(?:vw|vh|vmin|vmax|svw|svh|lvw|lvh|dvw|dvh|cqw|cqh)\b/', $source))->toBe(0, "Ekrana bağlı font-size: {$file}");
        expect(preg_match('/\bclamp\s*\(/', $source))->toBe(0, "clamp() kullanımı: {$file}");

        foreach (dsResponsiveBlocks($source) as $block) {
            expect(preg_match('/(?:^|[\s;{])font-size\s*:|--text-[a-z0-9]+\s*:|@apply[^;]*\btext-(?:xs|sm|base|lg|xl|2xl)\b/', $block))
                ->toBe(0, "Kırılıma bağlı yazı boyutu: {$file}");
        }
    }

    foreach (dsFiles(['php']) as $file) {
        $source = dsSource($file);

        expect(preg_match('/\btext-\[[^\]]*\]/', $source))->toBe(0, "Keyfi yazı boyutu sınıfı: {$file}");
        expect(preg_match('/(?:^|[\s"\'])(?:sm|md|lg|xl|2xl|max-[a-z0-9]+|min-[a-z0-9]+|@[a-z0-9]+):text-(?:xs|sm|base|lg|xl|2xl)\b/', $source))
            ->toBe(0, "Duyarlı yazı boyutu sınıfı: {$file}");
    }
});

it('uses no emoji or pictographic symbol in design system files', function () {
    foreach (dsFiles(['css', 'js', 'php']) as $file) {
        preg_match(DS_EMOJI_PATTERN, ProjectFiles::read($file), $match);

        expect($match)->toBe([], 'Emoji/simge karakteri: '.$file.' ('.($match[0] ?? '').')');
    }
});

it('detects responsive font size blocks (rule self-check)', function () {
    $blocks = dsResponsiveBlocks('.a { @media (min-width: 40rem) { .b { font-size: 1rem; } } } .c { @variant lg { display: grid; } }');

    expect($blocks)->toHaveCount(2)
        ->and(preg_match('/font-size\s*:/', $blocks[0]))->toBe(1)
        ->and(preg_match('/font-size\s*:/', $blocks[1]))->toBe(0);
});

/** Section dosyaları: dosya adı => Blade dosya yolu. */
function dsSectionFiles(): array
{
    $files = [];

    foreach (ProjectFiles::in(['resources/views/components/ui/section'], ['php']) as $path) {
        // Alt klasörler (shared/) ortak parçadır; yalnız doğrudan section dosyaları sayılır.
        if (dirname($path) === 'resources/views/components/ui/section') {
            $files[basename($path, '.blade.php')] = $path;
        }
    }

    ksort($files);

    return $files;
}

/** Section'ın yapısal iskeleti: etiket adlarının sırası (nitelik, metin ve Blade ifadeleri olmadan). */
function dsSkeleton(string $path): string
{
    $source = (string) preg_replace(['/\{\{--.*?--\}\}/s', '/@php.*?@endphp/s'], '', ProjectFiles::read($path));
    preg_match_all('/<([a-z][a-z0-9-]*)\b/i', $source, $tags);

    return implode(' ', array_filter($tags[1], fn (string $tag): bool => ! str_starts_with($tag, 'x-')));
}

it('keeps every section root class unique and named after its file', function () {
    $roots = [];

    foreach (dsSectionFiles() as $name => $path) {
        $source = dsSource($path);

        expect(preg_match("/<section\b.*?'class'\s*=>\s*'(ui-section-[a-z0-9-]+)'/s", $source, $match))->toBe(1, "Kök <section> sınıfı bulunamadı: {$name}");
        expect($match[1])->toBe("ui-section-{$name}", "Kök sınıf dosya adıyla aynı olmalı: {$name}");

        $roots[] = $match[1];
    }

    expect(count($roots))->toBeGreaterThanOrEqual(14)
        ->and(array_values(array_unique($roots)))->toBe($roots);
});

it('styles every section root class in the design system stylesheets', function () {
    $css = implode("\n", array_map(ProjectFiles::read(...), ProjectFiles::in(['resources/css/ds/components'], ['css'])));

    foreach (array_keys(dsSectionFiles()) as $name) {
        expect(str_contains($css, ".ui-section-{$name}"))->toBeTrue("Stil tanımı yok: ui-section-{$name}");
    }
});

it('gives every section a structurally distinct composition (no duplicated skeletons)', function () {
    $skeletons = array_map(dsSkeleton(...), dsSectionFiles());
    $names = array_keys($skeletons);

    foreach ($names as $i => $first) {
        foreach (array_slice($names, $i + 1) as $second) {
            expect($skeletons[$first])->not->toBe($skeletons[$second], "Aynı iskelet: {$first} / {$second}");

            similar_text($skeletons[$first], $skeletons[$second], $percent);

            expect($percent)->toBeLessThan(85, sprintf('Yapısal tekrar (%%%.0f benzer): %s / %s', $percent, $first, $second));
        }
    }
});

it('shows every section in the style guide gallery', function () {
    $gallery = ProjectFiles::read('resources/views/ds/styleguide/sections.blade.php');

    foreach (array_keys(dsSectionFiles()) as $name) {
        expect(str_contains($gallery, "<x-ui.section.{$name}"))->toBeTrue("Galeride yok: {$name}");
    }
});

/**
 * Kaynaktaki ham rem değerleri: `@media`/`@container` başlıkları (değişken okuyamaz) ve `tokens.css` dışarıda bırakılır.
 * 8rem ve üstü içerik ölçüsüdür (azami genişlik, esneme tabanı, ızgara sütunu); boşluk/boyut basamağı sayılmaz.
 *
 * @return list<string>
 */
function dsRawRemSpacing(string $css): array
{
    $css = (string) preg_replace('/@(?:media|container|supports)\b[^{;]*\{/', '{', $css);
    preg_match_all('/(?<![\w.#-])(-?\d*\.?\d+)rem\b/', $css, $matches);

    return array_values(array_filter($matches[0], fn (string $value): bool => $value !== '0rem' && abs((float) $value) < 8));
}

it('writes spacing and sizes with the spacing token instead of raw rem (one spacing dialect)', function () {
    foreach (dsFiles(['css']) as $file) {
        if (str_ends_with($file, 'resources/css/ds/tokens.css')) {
            continue;
        }

        expect(dsRawRemSpacing(dsSource($file)))->toBe([], "Ham rem (calc(var(--spacing) * N) yazılmalı): {$file}");
    }
});

it('detects raw rem spacing (rule self-check)', function () {
    expect(dsRawRemSpacing('.a { gap: 0.5rem; } @media (min-width: 40rem) { .b { width: 20rem; padding: 0.25rem; } }'))->toBe(['0.5rem', '0.25rem'])
        ->and(dsRawRemSpacing('.a { gap: calc(var(--spacing) * 2); max-width: 44rem; }'))->toBe([]);
});

/**
 * Kaynaktaki ham renk değerleri (#hex, rgb()/hsl()/oklch() vb.): renk yalnız `tokens.css` içinde tanımlanır, başka yerde değişkenle okunur.
 *
 * @return list<string>
 */
function dsRawColors(string $css): array
{
    preg_match_all('/#[0-9a-fA-F]{3,8}\b|\b(?:rgba?|hsla?|oklch|oklab|lab|lch|hwb)\(/', $css, $matches);

    return $matches[0];
}

/**
 * Kaynaktaki token dışı px değerleri: `@media`/`@container` eşikleri (değişken okuyamaz), 0 ve 1px (kenarlık/çizgi) kabul edilir.
 *
 * @return list<string>
 */
function dsRawPx(string $css): array
{
    $css = (string) preg_replace('/@(?:media|container|supports)\b[^{;]*\{/', '{', $css);
    preg_match_all('/(?<![\w.#-])(-?\d*\.?\d+)px\b/', $css, $matches);

    return array_values(array_filter($matches[0], fn (string $value): bool => ! in_array($value, ['0px', '1px', '-1px'], true)));
}

it('reads colors from tokens instead of writing raw color values outside tokens.css', function () {
    foreach (dsFiles(['css']) as $file) {
        if (str_ends_with($file, 'resources/css/ds/tokens.css')) {
            continue;
        }

        expect(dsRawColors(dsSource($file)))->toBe([], "Ham renk (token değişkeni okunmalı): {$file}");
    }
});

it('writes sizes with tokens instead of raw px outside tokens.css (media thresholds, 0 and 1px lines excepted)', function () {
    foreach (dsFiles(['css']) as $file) {
        if (str_ends_with($file, 'resources/css/ds/tokens.css')) {
            continue;
        }

        expect(dsRawPx(dsSource($file)))->toBe([], "Token dışı px (calc(var(--spacing) * N) veya token yazılmalı): {$file}");
    }
});

it('detects raw colors and raw px (rule self-check)', function () {
    expect(dsRawColors('.a { color: #fff; background: rgb(0 0 0 / 0.5); border-color: var(--border); }'))->toBe(['#fff', 'rgb('])
        ->and(dsRawColors('.a { color: var(--foreground); }'))->toBe([])
        ->and(dsRawPx('.a { gap: 12px; border: 1px solid; margin: 0px; } @media (min-width: 640px) { .b { top: 3px; } }'))->toBe(['12px', '3px'])
        ->and(dsRawPx('@media (min-width: 640px) { .a { border-width: 1px; } }'))->toBe([]);
});

it('defines only z-index tokens that are read and keeps every layer on the token scale', function () {
    $tokens = ProjectFiles::read('resources/css/ds/tokens.css');
    $usage = implode("\n", array_map(dsSource(...), array_filter(dsFiles(['css']), fn (string $file): bool => ! str_ends_with($file, 'resources/css/ds/tokens.css'))));

    preg_match_all('/--(z-[a-z]+)\s*:/', $tokens, $declared);

    foreach ($declared[1] as $name) {
        expect(str_contains($usage, "var(--{$name})"))->toBeTrue("Okunmayan z-index token'ı: --{$name}");
    }

    expect(preg_match('/z-index\s*:\s*calc\(/', $usage))->toBe(0, 'z-index ölçek dışı hesapla yazılmış');
});

it('reads link safety and field aria from the single helper instead of repeating it', function () {
    foreach (['input', 'select', 'textarea', 'choice'] as $name) {
        $source = dsSource("resources/views/components/ui/{$name}.blade.php");

        expect($source)->toContain('FieldAria::attributes')
            ->and(str_contains($source, "'-help'"))->toBeFalse("aria-describedby sonekleri tekrar yazılmış: {$name}")
            ->and(str_contains($source, "'-error'"))->toBeFalse("aria-describedby sonekleri tekrar yazılmış: {$name}");
    }

    foreach (dsFiles(['php']) as $file) {
        $source = dsSource($file);

        expect(preg_match('/href="\{\{\s*\$[^}]*\}\}"/', $source) === 1 && ! str_contains($source, 'SafeHref'))
            ->toBeFalse("Güvenli adres süzgecinden geçmeyen href: {$file}");
    }
});

it('defines every ui-* class used by section views in the stylesheets or scripts (no dead hooks)', function () {
    $assets = implode("\n", array_map(ProjectFiles::read(...), [
        ...ProjectFiles::in(['resources/css'], ['css']),
        ...ProjectFiles::in(['resources/js'], ['js']),
    ]));

    $views = [
        ...ProjectFiles::in(['resources/views/components/ui/section', 'resources/views/site/sections', 'resources/views/site/content'], ['php']),
    ];

    foreach ($views as $file) {
        preg_match_all('/class="([^"{]*)"/', dsSource($file), $attributes);

        foreach (explode(' ', implode(' ', $attributes[1])) as $class) {
            if (preg_match('/^ui-[a-z0-9-]+$/', $class) === 1) {
                expect(preg_match('/(?<![\w-])\.?'.preg_quote($class, '/').'(?![\w-])/', $assets))->toBe(1, "Tanımsız sınıf kancası: {$class} ({$file})");
            }
        }
    }
});

it('keeps one page container: sections and pages use ui-container instead of private container classes', function () {
    foreach (ProjectFiles::in(['resources/views', 'resources/css'], ['php', 'css']) as $file) {
        expect(dsSource($file))->not->toContain('ui-sb-container', "Eski kap sınıfı: {$file}");
    }
});

it('renders every text link through x-ui.link instead of a hand-written <a class="ui-link">', function () {
    foreach (ProjectFiles::in(['resources/views'], ['php']) as $file) {
        expect(preg_match('/<a\b[^>]*class="[^"]*\bui-link\b/', dsSource($file)))->toBe(0, "Elle yazılmış ui-link bağlantısı (x-ui.link kullan): {$file}");
    }
});

it('shows every public x-ui component in at least one styleguide specimen', function () {
    // Doğrudan çağrılmayan iç parçalar (başka bileşenin çekirdeği) ve üçüncü taraf betik yükleyen bot koruması rehberde çalıştırılmaz.
    $internal = ['captcha', 'choice', 'floating.trigger', 'nav.icon', 'nav.link', 'section.shared.b-actions'];

    $components = [];

    foreach (ProjectFiles::in(['resources/views/components/ui'], ['php']) as $file) {
        $name = substr($file, strlen('resources/views/components/ui/'), -strlen('.blade.php'));

        if (str_starts_with($name, 'styleguide/')) {
            continue;
        }

        $components[] = str_replace('/', '.', preg_replace('#/index$#', '', $name));
    }

    $shown = [];

    foreach (ProjectFiles::in(['resources/views/ds/styleguide'], ['php']) as $file) {
        preg_match_all('/:names="\[(.*?)\]"/s', ProjectFiles::read($file), $lists);
        preg_match_all("/'([a-z0-9.\-]+)'/", implode(' ', $lists[1]), $names);
        $shown = [...$shown, ...$names[1]];
    }

    $missing = array_values(array_diff($components, $shown, $internal));

    expect($missing)->toBe([], 'Rehberde örneği olmayan genel bileşenler: '.implode(', ', $missing));
});
