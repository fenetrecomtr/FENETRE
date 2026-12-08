<?php

use App\Support\DesignSystem\ButtonStyle;
use App\Support\DesignSystem\UnknownComponentValue;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Exceptions;
use Tests\Support\ProjectFiles;

/*
| Tasarım sistemi temeli: token tek kaynak, kırılım ve ölçüler token'dan okunur, düğme sözleşmesi tek sınıftan gelir.
| Yorumlar taramadan çıkarılır; kuralı anlatan açıklama cümleleri ihlal sayılmaz.
*/

/**
 * Bileşen ve sayfa CSS dosyaları (token dosyası hariç), yorumları çıkarılmış hâlde: dosya => içerik.
 *
 * @return array<string, string>
 */
function foundationCss(): array
{
    $sources = [];

    foreach (ProjectFiles::in(['resources/css/ds', 'resources/css/entries'], ['css']) as $file) {
        if (str_ends_with($file, 'resources/css/ds/tokens.css')) {
            continue;
        }

        $sources[$file] = (string) preg_replace('#/\*.*?\*/#s', '', ProjectFiles::read($file));
    }

    return $sources;
}

it('writes responsive breakpoints with the theme tokens instead of raw media queries', function () {
    foreach (foundationCss() as $file => $css) {
        expect(preg_match('/@media[^{]*\(\s*(?:min|max)-width\s*:/', $css))->toBe(0, "Ham @media genişlik sorgusu (width >= theme(--breakpoint-*) yazılmalı): {$file}");
    }
});

it('reads every rem length from a token (container query headers are the only exemption)', function () {
    foreach (foundationCss() as $file => $css) {
        $body = (string) preg_replace('/@(?:media|container|supports)\b[^{;]*\{/', '{', $css);
        preg_match_all('/(?<![\w.#-])(-?\d*\.?\d+)rem\b/', $body, $matches);

        expect(array_values(array_filter($matches[0], fn (string $value): bool => (float) $value !== 0.0)))
            ->toBe([], "Ham rem uzunluğu (token ya da calc(var(--spacing) * N) kullanılmalı): {$file}");
    }
});

it('draws border and accent lines with the line tokens, not raw pixels', function () {
    foreach (foundationCss() as $file => $css) {
        expect(preg_match('/(?<![\w-])border(?:-[a-z]+)*\s*:\s*[^;{}]*(?<![\w.-])\d+px\b/', $css, $match))->toBe(0, "Ham px çizgi kalınlığı (var(--border-width) / var(--emphasis-line)): {$file} → ".($match[0] ?? ''));
    }
});

it('defines the eyebrow tracking once and reads it without a literal fallback', function () {
    $tokens = ProjectFiles::read('resources/css/ds/tokens.css');

    expect(preg_match_all('/--tracking-eyebrow\s*:/', $tokens))->toBe(1);

    foreach (foundationCss() as $file => $css) {
        expect(preg_match('/letter-spacing\s*:\s*0?\.06em/', $css))->toBe(0, "Üst etiket harf aralığı ham yazılmış: {$file}")
            ->and(preg_match('/var\(--tracking-eyebrow\s*,/', $css))->toBe(0, "Üst etiket harf aralığında yedek değer: {$file}");
    }
});

it('keeps one button contract: variant and size lists live in ButtonStyle only', function () {
    foreach (['button', 'floating/trigger', 'overlay-trigger'] as $name) {
        $source = (string) preg_replace('/\{\{--.*?--\}\}/s', '', ProjectFiles::read("resources/views/components/ui/{$name}.blade.php"));

        expect($source)->toContain('ButtonStyle::')
            ->and(str_contains($source, "'destructive'"))->toBeFalse("Varyant listesi bileşende tekrar yazılmış: {$name}")
            ->and(str_contains($source, "'icon-lg', "))->toBeFalse("Boyut listesi bileşende tekrar yazılmış: {$name}")
            ->and(str_contains($source, 'ui-button chrome press'))->toBeFalse("Düğme sınıf bileşimi bileşende tekrar yazılmış: {$name}");
    }
});

it('normalises button variants and sizes in one place', function () {
    expect(ButtonStyle::variant('ghost'))->toBe('ghost')
        ->and(ButtonStyle::variant(null))->toBe('default')
        ->and(ButtonStyle::variantOrNull(null))->toBeNull()
        ->and(ButtonStyle::size('icon-sm'))->toBe('icon-sm')
        ->and(ButtonStyle::size(null))->toBe('md')
        ->and(ButtonStyle::isIconOnly('icon-lg'))->toBeTrue()
        ->and(ButtonStyle::isIconOnly('lg'))->toBeFalse();

    expect(fn () => ButtonStyle::variant('unknown'))->toThrow(UnknownComponentValue::class)
        ->and(fn () => ButtonStyle::variantOrNull('nope'))->toThrow(UnknownComponentValue::class)
        ->and(fn () => ButtonStyle::size('huge'))->toThrow(UnknownComponentValue::class);
});

it('keeps the page intact in production when a button gets an unknown value', function () {
    app()->detectEnvironment(fn (): string => 'production');

    expect(ButtonStyle::variant('unknown'))->toBe('default')
        ->and(ButtonStyle::variantOrNull('nope'))->toBe('default')
        ->and(ButtonStyle::size('huge'))->toBe('md');
});

it('reports an icon-only button that has no accessible name', function () {
    Exceptions::fake();

    Blade::render('<x-ui.button size="icon" icon="x-mark" />');
    Blade::render('<x-ui.overlay-trigger for="x" variant="ghost" size="icon">+</x-ui.overlay-trigger>');
    Blade::render('<x-ui.header />');

    Exceptions::assertReportedCount(2);
    Exceptions::assertReported(fn (LogicException $e): bool => str_contains($e->getMessage(), 'x-ui.button'));
    Exceptions::assertReported(fn (LogicException $e): bool => str_contains($e->getMessage(), 'x-ui.header'));
});

it('stays quiet when the icon-only button is named', function () {
    Exceptions::fake();

    Blade::render('<x-ui.button size="icon" icon="x-mark" label="Close" />');
    Blade::render('<x-ui.button size="icon-sm" aria-label="Close" icon="x-mark" />');
    Blade::render('<x-ui.button size="sm" icon="plus">Add</x-ui.button>');
    Blade::render('<x-ui.header brand-label="Home" />');

    Exceptions::assertNothingReported();
});
