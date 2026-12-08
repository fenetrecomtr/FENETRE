<?php

use App\Support\Lang\Hreflang;

it('lists an alternate per supported locale plus x-default', function () {
    config(['locales.default' => 'tr', 'locales.supported' => ['tr' => 'Türkçe', 'en' => 'English', 'de' => 'Deutsch']]);

    $alternates = Hreflang::alternates(fn (string $locale): string => "https://example.test/{$locale}/about");

    expect($alternates)->toBe([
        ['hreflang' => 'tr', 'href' => 'https://example.test/tr/about'],
        ['hreflang' => 'en', 'href' => 'https://example.test/en/about'],
        ['hreflang' => 'de', 'href' => 'https://example.test/de/about'],
        ['hreflang' => 'x-default', 'href' => 'https://example.test/tr/about'],
    ]);
});

it('skips locales without a translation of the page', function () {
    config(['locales.default' => 'tr', 'locales.supported' => ['tr' => 'Türkçe', 'en' => 'English']]);

    $alternates = Hreflang::alternates(fn (string $locale): ?string => $locale === 'tr' ? 'https://example.test/' : null);

    expect(array_column($alternates, 'hreflang'))->toBe(['tr', 'x-default']);
});

it('builds the site URL scheme: unprefixed default locale, prefixed others, trailing slash', function () {
    config(['locales.default' => 'tr', 'locales.supported' => ['tr' => 'Türkçe', 'en' => 'English']]);

    expect(array_column(Hreflang::prefixed('https://example.test/', 'products'), 'href'))
        ->toBe(['https://example.test/products/', 'https://example.test/en/products/', 'https://example.test/products/'])
        ->and(array_column(Hreflang::prefixed('https://example.test'), 'href')[1])->toBe('https://example.test/en/');
});
