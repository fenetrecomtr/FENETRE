<?php

use App\Support\DesignSystem\TokenCatalog;
use App\Support\Pwa\Color;
use Tests\Support\ProjectFiles;

/*
| Token katmanları ve renk sözleşmesi: ham hex yalnız primitive katmanındadır, karışım yüzdeleri yalnız token dosyasındadır,
| metin/zemin çiftleri ölçülür, okunmayan token birikmez ve yön bağımlı kurallar mantıksal özelliklerle yazılır.
*/

/** Yorumları çıkarılmış kaynak. */
function tokenSource(string $file): string
{
    return (string) preg_replace(['#/\*.*?\*/#s', '#\{\{--.*?--\}\}#s'], '', ProjectFiles::read($file));
}

/** @return list<string> Token dosyası dışındaki tasarım sistemi stil dosyaları. */
function tokenConsumerCss(): array
{
    return array_values(array_filter(
        ProjectFiles::in(['resources/css/ds', 'resources/css/entries'], ['css']),
        fn (string $file): bool => ! str_ends_with($file, 'ds/tokens.css'),
    ));
}

/** Ada göre token rengi. */
function tokenColor(string $name): string
{
    return app(TokenCatalog::class)->color("color-{$name}");
}

it('keeps raw hex values out of the semantic layer', function () {
    $source = tokenSource('resources/css/ds/tokens.css');
    $semantic = substr($source, (int) strpos($source, '@theme static'));

    expect(strpos($source, '@theme static'))->not->toBeFalse()
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $semantic))->toBe(0);
});

it('leaves named black/white colors and mix percentages to the token file', function () {
    $named = '/(?<![-\w])(?:black|white)(?![-\w])/';
    $percentage = '/color-mix\([^;]*?\s\d*\.?\d+%/';

    // Kuralın kendisi ihlali yakalıyor mu? (`white-space` bir renk değildir.)
    expect(preg_match($named, 'color: white;'))->toBe(1)
        ->and(preg_match($named, 'white-space: nowrap;'))->toBe(0)
        ->and(preg_match($percentage, 'x: color-mix(in srgb, red 40%, transparent);'))->toBe(1)
        ->and(preg_match($percentage, 'x: color-mix(in srgb, currentColor var(--state-pressed-mix), transparent);'))->toBe(0);

    foreach (tokenConsumerCss() as $file) {
        $css = tokenSource($file);

        expect(preg_match($named, $css))->toBe(0, "Adlı siyah/beyaz renk: {$file}")
            ->and(preg_match($percentage, $css))->toBe(0, "Yerel color-mix yüzdesi (durum token'ı kullanılmalı): {$file}");
    }
});

it('meets the contrast floor of every accent, status and neutral pair', function (string $foreground, string $background, float $minimum) {
    expect(Color::contrast(tokenColor($foreground), tokenColor($background)))->toBeGreaterThanOrEqual($minimum);
})->with(function () {
    $pairs = [
        ['primary-foreground', 'primary', 4.5],
        ['primary-foreground', 'primary-hover', 4.5],
        ['primary-soft-foreground', 'primary-soft', 4.5],
        ['primary-soft-foreground', 'background', 4.5],
        ['primary', 'primary-soft', 4.5],
        ['muted-foreground', 'primary-soft', 4.5],
        ['input', 'primary-soft', 3.0],
        ['info-foreground', 'info', 4.5],
        ['info', 'info-soft', 4.5],
        ['info-soft-foreground', 'info-soft', 4.5],
    ];

    foreach (['destructive', 'success', 'warning'] as $status) {
        $pairs[] = ["{$status}-foreground", $status, 4.5];
        $pairs[] = ["{$status}-soft-foreground", "{$status}-soft", 4.5];
    }

    foreach (['background', 'muted', 'muted-hover', 'secondary', 'accent'] as $surface) {
        $pairs[] = ['foreground', $surface, 4.5];
        $pairs[] = ['muted-foreground', $surface, 4.5];
    }

    // Düz durum renkleri nötr yüzeylerde metin olarak da kullanılır (trend, ikon, hata satırı): yüzeyin her tonunda AA.
    foreach (['destructive', 'success', 'warning', 'info'] as $status) {
        foreach (['background', 'muted', 'muted-hover', 'secondary', 'secondary-hover', 'accent', 'primary-soft', 'featured-surface'] as $surface) {
            $pairs[] = [$status, $surface, 4.5];
        }
    }

    foreach (['secondary-hover', 'primary-soft', 'featured-surface'] as $surface) {
        $pairs[] = ['foreground', $surface, 4.5];
        $pairs[] = ['muted-foreground', $surface, 4.5];
    }

    // İkincil düğme/çip üstüne gelme tonu yalnız kendi metnini taşır (yüzey değil, durum tonu).
    $pairs[] = ['secondary-foreground', 'secondary-hover', 4.5];

    foreach (['background', 'muted', 'secondary', 'accent'] as $surface) {
        $pairs[] = ['input', $surface, 3.0];
        $pairs[] = ['ring', $surface, 3.0];
    }

    foreach ($pairs as [$foreground, $background, $minimum]) {
        yield "{$foreground} on {$background}" => [$foreground, $background, $minimum];
    }
});

it('keeps info apart from the accent and neighbouring neutral steps apart from each other', function () {
    expect(Color::distance(tokenColor('info'), tokenColor('primary')))->toBeGreaterThanOrEqual(0.15)
        ->and(Color::distance(tokenColor('info-soft'), tokenColor('primary-soft')))->toBeGreaterThanOrEqual(0.02);

    foreach ([['background', 'muted'], ['muted', 'secondary'], ['secondary', 'accent']] as [$lighter, $darker]) {
        expect(Color::distance(tokenColor($lighter), tokenColor($darker)))->toBeGreaterThanOrEqual(0.012, "{$lighter} / {$darker}");
    }
});

it('reads every semantic token somewhere, or lists it as reserved', function () {
    $tokens = ProjectFiles::read('resources/css/ds/tokens.css');
    $reserved = ['color-success-foreground', 'color-warning-foreground', 'color-on-primary-line', 'breakpoint-xl'];
    $consumers = implode("\n", array_map(
        tokenSource(...),
        ProjectFiles::in(['resources/css', 'resources/views', 'resources/js', 'app'], ['css', 'php', 'js']),
    ));

    preg_match_all('/^\s*--((?:color|shadow|radius|ease|duration|z|breakpoint|panel|container)-[a-z0-9-]*[a-z0-9]):\s*(?!initial)/m', (string) preg_replace('#/\*.*?\*/#s', '', $tokens), $declared);

    $unread = [];

    foreach (array_unique($declared[1]) as $name) {
        [$family, $short] = explode('-', $name, 2);
        $utility = match ($family) {
            'color' => '(?:bg|text|border|ring|fill|stroke|outline|decoration|from|via|to|accent|caret|divide|shadow)-'.preg_quote($short, '/'),
            'shadow' => 'shadow-'.preg_quote($short, '/'),
            'radius' => 'rounded(?:-[a-z]{1,2})?-'.preg_quote($short, '/'),
            'ease' => 'ease-'.preg_quote($short, '/'),
            'breakpoint' => '(?:'.preg_quote($short, '/').':|@variant\s+(?:max-)?'.preg_quote($short, '/').'\b|--breakpoint-'.preg_quote($short, '/').')',
            default => '(?!)',
        };

        // `--color-x` okunuşu: var(), theme(), utility adı ya da TokenCatalog'a ad olarak verilmesi.
        $read = preg_match('/(?:var\(|theme\()\s*--'.preg_quote($name, '/').'(?![a-z0-9-])/', $consumers.$tokens) === 1
            || preg_match('/(?<![a-z0-9-])'.$utility.'(?![a-z0-9-])/', $consumers) === 1
            || str_contains($consumers, "'{$name}'");

        if (! $read && ! in_array($name, $reserved, true)) {
            $unread[] = $name;
        }
    }

    expect($unread)->toBe([]);

    foreach ($reserved as $name) {
        expect($tokens)->toContain("`--{$name}`");
    }
});

it('does not bring the renamed names back', function (string $old) {
    foreach (ProjectFiles::in(['resources/css', 'resources/views', 'resources/js', 'app', 'public/errors'], ['css', 'php', 'js']) as $file) {
        expect(str_contains(ProjectFiles::read($file), $old))->toBeFalse("Eski ad `{$old}`: {$file}");
    }
})->with([
    '--accent-line', '--z-sheet:', 'var(--z-sheet)', 'data-tone="accent"', "data-tone='accent'", '[data-tone="accent"]',
    '--font-weight-bold', '--measure-heading', '--sidebar-width', 'SiteSecurityHeaders',
]);

it('writes horizontal placement with logical properties so right-to-left pages mirror', function () {
    // Bilinçli fiziksel kullanımlar: güvenli alan (cihazın fiziksel kenarı), RTL karşılığı ve tooltip yönü.
    $physical = '/(?:^|[;{]\s*)(?:margin|padding)-(?:left|right)\s*:(?!\s*0\s*;)(?![^;]*safe)|(?:^|[;{]\s*)text-align\s*:\s*(?:left|right)\b/m';

    expect(preg_match($physical, '{ margin-left: 1px; }'))->toBe(1)
        ->and(preg_match($physical, '{ margin-inline-start: 1px; }'))->toBe(0);

    foreach (tokenConsumerCss() as $file) {
        expect(preg_match($physical, tokenSource($file)))->toBe(0, "Fiziksel yön özelliği: {$file}");
    }

    foreach (tokenConsumerCss() as $file) {
        // Fiziksel yön adı taşıyan tooltip yerleşimleri (`data-placement="left|right"`) bilinçli olarak çevrilmez.
        $mirrored = (string) preg_replace('/\.ui-tooltip\[data-placement="(?:left|right)"\][^{]*\{[^}]*\}/', '', tokenSource($file));
        // İpucu konum değişkenleri (`--ui-hint-from/-to`) tek `translate` bildiriminde okunur; yönsüzlük atandıkları yerde denetlenir.
        preg_match_all('/translateX\(([^;]+)\)|(?:translate|--ui-hint-(?:from|to)):(?!\s*var\(--ui-hint-(?:from|to)\b)\s*([^;]+);/', $mirrored, $moves, PREG_SET_ORDER);

        foreach ($moves as $move) {
            $horizontal = trim(($move[1] ?? '') !== '' ? $move[1] : explode(' ', trim($move[2] ?? '0'))[0]);

            // `--ui-hint-shift` JS'in ölçtüğü fiziksel pikseldir (çarpışma itmesi).
            if (preg_match('/^(?:0|none|-50%|var\(--ui-hint-shift\b|var\(--dir\)|calc\(.*var\(--dir\).*)/', $horizontal) !== 1) {
                expect($horizontal)->toBe('', "Yönsüz yatay kaydırma (--dir kullanılmalı): {$file}");
            }
        }
    }
});

it('selects the writing direction by attribute, because the build rewrites the :dir() pseudo class into a language list', function () {
    expect(tokenSource('resources/css/ds/base.css'))->toMatch('/\[dir="rtl"\]\s*\{\s*--dir:\s*-1;/');

    foreach (tokenConsumerCss() as $file) {
        expect(tokenSource($file))->not->toContain(':dir(', $file);
    }
});

it('keeps skeletons and tooltips visible in forced colors', function () {
    $css = tokenSource('resources/css/ds/components/contrast.css');

    expect($css)->toContain('forced-colors: active')
        ->toMatch('/\.ui-skeleton[^{]*\{[^}]*GrayText/')
        ->toMatch('/\.ui-tooltip-content[^{]*\{[^}]*CanvasText/');
});

it('offers the shared type styles as utilities', function () {
    $tokens = ProjectFiles::read('resources/css/ds/tokens.css');

    foreach (['title', 'body', 'meta', 'eyebrow'] as $style) {
        expect($tokens)->toContain("@utility type-{$style} {");
    }
});

it('writes spacing multipliers in quarter-unit steps only', function () {
    // 0,25 birim = 1px: ölçek dışı (ör. 4.3) çarpanlar tasarımın ritmini bozar.
    foreach (tokenConsumerCss() as $file) {
        preg_match_all('/var\(--spacing\)\s*\*\s*(\d*\.?\d+)/', tokenSource($file), $multipliers);

        foreach ($multipliers[1] as $multiplier) {
            expect(fmod((float) $multiplier * 4, 1.0))->toBe(0.0, "Çeyrek birim dışı boşluk çarpanı {$multiplier}: {$file}");
        }
    }
});

it('keeps the token file free of oklch values outside comments', function () {
    // Hex yazılır (e-posta/belge çıktıları oklch okuyamaz); oklch yalnız yorumda karşılık olarak durur.
    expect(tokenSource('resources/css/ds/tokens.css'))->not->toContain('oklch(');
});

it('keeps the skip link above every other layer', function () {
    $tokens = ProjectFiles::read('resources/css/ds/tokens.css');
    preg_match_all('/--z-([a-z-]+):\s*(\d+);/', $tokens, $layers, PREG_SET_ORDER);
    $order = array_column($layers, 2, 1);

    expect(max($order))->toBe($order['skip'])
        ->and(tokenSource('resources/css/ds/base.css'))->toContain('z-index: var(--z-skip)');
});
