<?php

use App\Support\DesignSystem\TokenCatalog;
use App\Support\Pwa\Color;
use Tests\Support\ProjectFiles;

/*
| Tek renk kaynağı: e-posta teması, örnek çizimler, statik hata sayfaları ve fatura belgesi (PDF/yazdırma) tarayıcı CSS'ini okuyamaz, bu yüzden renklerini sabit yazar.
| Yazdığı her renk `tokens.css` içindeki bir token değeriyle birebir aynı olmalıdır; token değişince bu test ayrışmayı yakalar.
*/

/** Kaynaktaki onaltılık renkler; üç haneli kısaltma altı haneye açılır, karşılaştırma küçük harfle yapılır. */
function outputPaletteColors(string $file): array
{
    preg_match_all('/#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b/', ProjectFiles::read($file), $matches);

    return array_values(array_unique(array_map(
        fn (string $hex): string => '#'.strtolower(strlen($hex) === 3 ? preg_replace('/(.)/', '$1$1', $hex) : $hex),
        $matches[1],
    )));
}

/** Her adlı token'ın çözülmüş opak rengi (renk olmayan ve yarı saydam token'lar dışarıda kalır). */
function outputPaletteTokenColors(): array
{
    $tokens = app(TokenCatalog::class);
    $colors = [];

    foreach (array_merge(...array_values($tokens->reference())) as $name) {
        $color = Color::normalize($tokens->value($name));

        if ($color !== null) {
            $colors[$color] = $name;
        }
    }

    return $colors;
}

it('writes only token colors in the mail theme, the invoice document and the system surfaces', function (string $file) {
    $tokenColors = outputPaletteTokenColors();

    foreach (outputPaletteColors($file) as $color) {
        // Yorumda ya da başka bir değerin parçası olarak geçmek yetmez: renk, bir token'ın çözülmüş değerine birebir eşit olmalı.
        expect(array_key_exists($color, $tokenColors))->toBeTrue("Hiçbir token'ın değeri olmayan renk {$color}: {$file}");
    }
})->with([
    'resources/views/site/mail/theme.css',
    'resources/views/billing/invoices/document.blade.php',
    'public/errors/errors.css',
]);

it('gives every color variable of the static error stylesheet the value of the token with the same name', function () {
    preg_match('/:root \{(.*?)\}/s', ProjectFiles::read('public/errors/errors.css'), $root);
    preg_match_all('/--([a-z-]+):\s*(#[0-9a-fA-F]{3,6})\s*;/', $root[1] ?? '', $variables, PREG_SET_ORDER);

    expect(count($variables))->toBeGreaterThanOrEqual(10);

    foreach ($variables as [, $name, $value]) {
        expect(strtolower($value))->toBe(app(TokenCatalog::class)->color("color-{$name}"), "errors.css --{$name} token'dan ayrışmış");
    }
});

it('draws the error code with the outline badge measures of the design system', function () {
    $tokens = ProjectFiles::read('resources/css/ds/tokens.css');
    $errors = ProjectFiles::read('public/errors/errors.css');

    preg_match('/\.error-code \{(.*?)\}/s', $errors, $block);

    expect($block[1] ?? '')
        ->toContain('border-radius: 9999px', 'font-weight: 500')
        ->and($tokens)->toContain('--radius-full: 9999px', '--font-weight-medium: 500', '--badge-md: 1.25rem');
});

it('paints the static mail theme and error stylesheet with the accent token', function () {
    $accent = app(TokenCatalog::class)->color('color-primary');
    preg_match('/\.button-primary \{(.*?)\}/s', ProjectFiles::read('resources/views/site/mail/theme.css'), $button);

    expect($button[1] ?? '')->toContain("background-color: {$accent};")
        ->and(ProjectFiles::read('public/errors/errors.css'))->toContain("--primary: {$accent};", "--ring: {$accent};");
});

it('reads the colors of a source file (rule self-check)', function () {
    $tokens = app(TokenCatalog::class);

    expect(outputPaletteColors('resources/views/site/mail/theme.css'))->toContain($tokens->color('color-primary'), $tokens->color('color-background'));
});

it('writes only token lengths and durations in the static error stylesheet', function () {
    $tokens = ProjectFiles::read('resources/css/ds/tokens.css');
    $css = (string) preg_replace('#/\*.*?\*/#s', '', ProjectFiles::read('public/errors/errors.css'));

    preg_match_all('/(?<![\w.#-])-?\d*\.?\d+(?:rem|px|ms|em)\b/', $css, $lengths);

    foreach (array_unique($lengths[0]) as $length) {
        // Değer ya bir token'ın değeridir ya da yarım aralık adımının (0,125rem) katıdır.
        $isToken = str_contains($tokens, $length);
        $isStep = str_ends_with($length, 'rem') && fmod((float) $length * 8, 1.0) === 0.0;

        expect($isToken || $isStep)->toBeTrue("errors.css token dışı ölçü {$length}");
    }
});

it('draws the static button with the control, radius and type tokens of the design system button', function () {
    $tokens = app(TokenCatalog::class);
    preg_match('/\.sys-button \{(.*?)\}/s', ProjectFiles::read('public/errors/errors.css'), $block);

    expect($block[1] ?? '')
        ->toContain('height: '.$tokens->value('control-md'))
        ->toContain('border-radius: '.$tokens->value('radius-md'))
        ->toContain('font-size: '.$tokens->value('text-sm'))
        ->toContain('font-weight: '.$tokens->value('font-weight-medium'))
        ->and(ProjectFiles::read('public/errors/errors.css'))->toContain('max(100%, '.$tokens->value('hit-min').')');
});
