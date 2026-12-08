<?php

use App\Support\DesignSystem\TokenCatalog;
use App\Support\Pwa\Color;
use Tests\Support\ProjectFiles;

/* İkinci inceleme turunda bulunan stil hatalarının geri gelmesini engelleyen kurallar. Yerleşim ölçümleri tarayıcı koşusundadır. */

/** Yorumları çıkarılmış stil dosyası. */
function reviewCss(string $file): string
{
    return (string) preg_replace('#/\*.*?\*/#s', '', ProjectFiles::read($file));
}

/** Tasarım sistemi bileşen dosyası. */
function componentCss(string $name): string
{
    return reviewCss("resources/css/ds/components/{$name}.css");
}

it('keeps the layout contracts of the review', function (string $file, string $pattern) {
    expect(componentCss($file))->toMatch($pattern);
})->with([
    'open More sheet raises the whole tab bar' => ['navigation', '/\.ui-tabbar:has\(\.ui-tabbar-more\[open\]\)\s*\{\s*z-index:\s*var\(--z-tabbar-sheet\)/'],
    'open mobile menu hides the cards' => ['navigation', '/body:has\(\.ui-mobile-menu\[open\]\) :is\(\.ui-consent:not\(\[data-preview\]\), \.ui-install\)/'],
    'tab cells never get narrower than their word' => ['navigation', '/\.ui-tabbar-cell\s*\{[^}]*min-width:\s*min-content/'],
    'two footer columns stay together' => ['navigation', '/&:has\(> :nth-child\(3\)\)\s*\{[^}]*space-between/'],
    'floating panels fit short viewports' => ['overlays', '/max-height:\s*min\([^;]*100dvh/'],
    'closed hints take no space before the script' => ['overlays', '/:not\(\[data-ready\], :hover, :focus-within\) > :is\(\.ui-tooltip-content, \.ui-hover-card-content\)\s*\{\s*display:\s*none/'],
    'headings do not hyphenate on wide screens' => ['layout', '/\.ui-section-services-index-title\s*\{\s*overflow-wrap:\s*break-word;\s*hyphens:\s*manual/'],
    'busy button hides its text in forced colors' => ['contrast', '/forced-color-adjust:\s*none;[^}]*color:\s*transparent/'],
    'last table row contains its hit area' => ['data', '/\.ui-table-row:last-child > :has\(\.hit-area\)\s*\{\s*height:\s*var\(--hit-min\)/'],
    'stacked table caption spans the table' => ['data', '/\.ui-table-caption\s*\{\s*display:\s*block;\s*width:\s*100%/'],
    'focused marquee stands still' => ['sections-a', '/\.ui-section-logo-wall-marquee-row:has\(:focus-visible\) \.ui-section-logo-wall-marquee-track\s*\{[^}]*animation:\s*none/'],
    'wide gallery shows part of the next screen' => ['sections-a', '/flex-basis:\s*calc\(\(100cqi - var\(--spacing\) \* 8\) \/ 2\.25\)/'],
    'wide table of contents is open before the script' => ['data', '/\.ui-toc:not\(\[data-ready\]\) > details\.ui-toc-inner::details-content/'],
    'print hides the application chrome' => ['print', '/@media print\s*\{\s*:is\([^)]*\.ui-header,[^)]*\.ui-tabbar/'],
]);

it('lets every column track shrink to its container', function () {
    foreach (ProjectFiles::in(['resources/css'], ['css']) as $file) {
        expect(reviewCss($file))->not->toMatch('/minmax\(\s*var\(--col-min/', $file);
    }
});

it('scopes tab selection to the own strip of a tab group', function () {
    foreach (['data', 'contrast'] as $file) {
        expect(componentCss($file))->not->toMatch('/\.ui-tabs[^\n{]*:has\(\.ui-tabs-radio/')
            ->not->toMatch('/\.ui-tabs\[data-(?:variant|size)="\w+"\] \.ui-tabs-/');
    }
});

it('loads the print layer with the design system', function () {
    expect(ProjectFiles::read('resources/css/entries/ds.css'))->toContain('components/print.css');
});

it('declares each merged rule once', function () {
    expect(substr_count(componentCss('sections-a'), '.ui-section-metrics-ledger-table :is(.ui-section-metrics-ledger-note, .ui-section-metrics-ledger-col-note) {'))->toBe(1)
        ->and(componentCss('patterns'))->not->toContain('.ui-empty')
        ->and(ProjectFiles::read('resources/css/ds/tokens.css'))->not->toContain('on-primary-muted');
});

it('raises contrast by token overrides alone when more contrast is preferred', function () {
    $css = componentCss('contrast');
    $block = substr($css, (int) strpos($css, '@media (prefers-contrast: more)'));

    expect($block)->toMatch('/^@media \(prefers-contrast: more\)\s*\{\s*:root\s*\{[^{}]*\}\s*\}\s*$/')
        ->and($block)->toContain('--underline-color: currentColor')->toContain('--ring-width: calc(var(--border-width) * 3)');

    preg_match_all('/--color-([\w-]+):\s*var\(--([\w-]+)\)/', $block, $overrides, PREG_SET_ORDER);
    $tokens = app(TokenCatalog::class);
    $color = [];

    foreach ($overrides as [, $name, $source]) {
        $color[$name] = str_starts_with($source, 'color-') ? $tokens->color($source) : (string) $tokens->raw($source);
    }

    foreach (['background', 'muted', 'secondary', 'accent'] as $surface) {
        $background = $tokens->color("color-{$surface}");

        expect(Color::contrast($color['border'], $background))->toBeGreaterThanOrEqual(3.0, "border / {$surface}")
            ->and(Color::contrast($color['border-strong'], $background))->toBeGreaterThanOrEqual(4.5, "border-strong / {$surface}")
            ->and(Color::contrast($color['input'], $background))->toBeGreaterThanOrEqual(4.5, "input / {$surface}")
            ->and(Color::contrast($color['muted-foreground'], $background))->toBeGreaterThanOrEqual(7.0, "muted-foreground / {$surface}");
    }
});
