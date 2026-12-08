<?php

use App\Support\Pwa\PwaSurface;
use App\Support\Pwa\ShortcutCatalog;

it('filters unknown keys, deduplicates and limits the shortcuts', function () {
    $resolved = ShortcutCatalog::resolve(['customers', 'nope', 'customers', 'plans', 'modules', 'settings', 'dashboard']);

    expect(array_column($resolved, 'key'))->toBe(['customers', 'plans', 'modules', 'settings']);
});

it('builds relative urls from the panel path', function () {
    foreach (ShortcutCatalog::resolve(ShortcutCatalog::keys()) as $shortcut) {
        expect($shortcut['url'])->toStartWith(PwaSurface::panelPath())->not->toContain('http');
    }
});

it('has a translated label for every catalog key in every language', function () {
    foreach (array_keys(config('locales.supported')) as $locale) {
        foreach (ShortcutCatalog::keys() as $key) {
            expect(ShortcutCatalog::label($key, $locale))->not->toBe('pwa.shortcuts.'.$key);
        }
    }
});
