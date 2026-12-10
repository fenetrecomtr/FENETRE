<?php

use App\Support\DesignSystem\TokenCatalog;

/* Token okuyucusu: takma ad, `calc()` ve `color-mix()` çözümü tarayıcının hesapladığı değeri verir; döngü hatadır. */

/** Geçici bir token dosyasından okuyucu. */
function temporaryCatalog(string $css): TokenCatalog
{
    $path = (string) tempnam(sys_get_temp_dir(), 'tokens');
    file_put_contents($path, $css);

    // Okuyucu dosyayı geç (ilk sorguda) okur; bu yüzden geçici dosya süreç sonunda silinir.
    register_shutdown_function(static fn (): bool => @unlink($path));

    return new TokenCatalog($path);
}

it('resolves aliases, fallbacks, calculations and mixes', function () {
    $catalog = temporaryCatalog(<<<'CSS'
    :root {
        --brand-600: #2f45d3;
        --radius: 0.5rem;
        --color-primary: var(--brand-600);
        --color-ring: var(--color-primary);
        --color-missing: var(--nowhere, #ffffff);
        --radius-sm: calc(var(--radius) * 0.5);
        --radius-xl: calc(var(--radius) * 1.5);
        --color-half: color-mix(in srgb, #000000, #ffffff 50%);
        --color-veil: color-mix(in srgb, var(--color-primary) 40%, transparent);
    }
    CSS);

    expect($catalog->value('color-ring'))->toBe('#2f45d3')
        ->and($catalog->raw('color-ring'))->toBe('var(--color-primary)')
        ->and($catalog->color('color-missing'))->toBe('#ffffff')
        ->and($catalog->value('radius-sm'))->toBe('0.25rem')
        ->and($catalog->value('radius-xl'))->toBe('0.75rem')
        ->and($catalog->color('color-half'))->toBe('#808080')
        ->and($catalog->value('color-veil'))->toBe('rgb(47 69 211 / 0.4)')
        ->and($catalog->value('unknown'))->toBeNull()
        ->and(fn () => $catalog->color('color-veil'))->toThrow(LogicException::class);
});

it('fails loudly on an alias cycle', function () {
    $catalog = temporaryCatalog(":root {\n    --a: var(--b);\n    --b: var(--a);\n}\n");

    expect(fn () => $catalog->value('a'))->toThrow(LogicException::class, '--a -> --b -> --a');
});

it('resolves every color token of the real file', function () {
    foreach (app(TokenCatalog::class)->group('color') as $name => $value) {
        expect(str_contains($value, 'var(') || str_contains($value, 'color-mix'))->toBeFalse($name);
    }
});

it('derives every radius step from the single radius token', function () {
    $catalog = app(TokenCatalog::class);

    foreach (['xs', 'sm', 'md', 'xl'] as $step) {
        expect($catalog->raw("radius-{$step}"))->toContain('var(--radius)');
    }

    expect($catalog->raw('radius-lg'))->toBe('var(--radius)');
});

it('lists every declared token in exactly one reference group', function () {
    $catalog = app(TokenCatalog::class);
    $listed = array_merge(...array_values($catalog->reference()));
    preg_match_all('/^\s*--([a-z0-9-]+):(?!\s*initial\s*;)[^;]+;/m', (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents(resource_path('css/ds/tokens.css'))), $declared);

    expect($listed)->toEqualCanonicalizing($declared[1])
        ->and($catalog->isPrimitive('neutral-600'))->toBeTrue()
        ->and($catalog->isPrimitive('color-primary'))->toBeFalse();
});

it('refuses a token that is declared twice', function () {
    $catalog = temporaryCatalog(":root {\n    --a: 1rem;\n    --a: 2rem;\n}\n");

    expect(fn () => $catalog->value('a'))->toThrow(LogicException::class, '--a');
});
