<?php

use App\Support\Cms\SeedArtScenes;
use App\Support\Cms\SeedArtShapes;
use App\Support\Cms\SeedPlaceholderArt;
use App\Support\DesignSystem\TokenCatalog;

/*
| Tohum çizimleri: betiksiz, yazısız, tasarım sistemi renklerinde düz SVG.
*/

/**
 * Tüm tohum çizimleri (anahtar => SVG).
 *
 * @return array<string, string>
 */
function allSeedArt(): array
{
    $art = ['logo' => SeedArtScenes::logoMark(), 'icon' => SeedArtScenes::appIcon(), 'share' => SeedArtScenes::shareImage()];

    foreach (SeedPlaceholderArt::SCREENS as $screen) {
        $art['screen-'.$screen] = SeedPlaceholderArt::screen($screen);
    }

    foreach (range(0, SeedArtScenes::COVERS - 1) as $index) {
        $art['cover-'.$index] = SeedArtScenes::cover($index);
    }

    foreach (SeedArtScenes::ILLUSTRATIONS as $key) {
        $art['illustration-'.$key] = SeedArtScenes::illustration($key);
    }

    return $art;
}

it('produces well-formed SVG documents', function () {
    foreach (allSeedArt() as $name => $svg) {
        $document = new DOMDocument;

        expect(@$document->loadXML($svg))->toBeTrue("{$name} geçerli XML değil")
            ->and($document->documentElement->getAttribute('viewBox'))->not->toBeEmpty();
    }
});

it('contains no script, link, inline style, text or event handler', function () {
    foreach (allSeedArt() as $name => $svg) {
        expect($svg)->not->toMatch('/<script|<foreignObject|<text|<style|<image|<a[\s>]|href=|style=|\son[a-z]+=|javascript:|<!ENTITY|<!DOCTYPE/i', "{$name} yasak öğe içeriyor");
    }
});

it('uses only design system token colors', function () {
    $tokens = new TokenCatalog;
    $palette = collect((new ReflectionClass(SeedArtShapes::class))->getConstants())
        ->map(fn (string $token): string => $tokens->color($token))
        ->values()
        ->all();

    foreach (allSeedArt() as $name => $svg) {
        preg_match_all('/#[0-9a-fA-F]{6}\b/', $svg, $colors);

        expect(array_diff(array_unique($colors[0]), $palette))->toBe([], "{$name} palet dışı renk içeriyor");
    }
});

it('draws every cover and screen differently', function () {
    $covers = array_map(fn (int $index): string => SeedArtScenes::cover($index), range(0, SeedArtScenes::COVERS - 1));
    $screens = array_map(fn (string $screen): string => SeedPlaceholderArt::screen($screen), SeedPlaceholderArt::SCREENS);

    expect(array_unique($covers))->toHaveCount(SeedArtScenes::COVERS)
        ->and(array_unique($screens))->toHaveCount(count(SeedPlaceholderArt::SCREENS));
});

it('uses the declared canvas sizes', function () {
    expect(SeedPlaceholderArt::screen('table'))->toContain('width="'.SeedPlaceholderArt::SCREEN_WIDTH.'" height="'.SeedPlaceholderArt::SCREEN_HEIGHT.'"')
        ->and(SeedArtScenes::cover(0))->toContain('width="1200" height="630"')
        ->and(SeedArtScenes::shareImage())->toContain('width="1200" height="630"')
        ->and(SeedArtScenes::logoMark())->toContain('width="512" height="512"');
});

it('writes no color literal of its own: every seed color is a design token', function () {
    foreach (['SeedArtShapes', 'SeedArtScenes', 'SeedPlaceholderArt'] as $class) {
        $source = (string) file_get_contents(app_path("Support/Cms/{$class}.php"));

        expect(preg_match('/#[0-9a-fA-F]{6}\b|#[0-9a-fA-F]{3}\b/', $source, $match))->toBe(0, "{$class} renk değişmezi içeriyor: ".($match[0] ?? ''));
    }
});
