<?php

use App\Enums\Cms\PageKind;
use App\Settings\PwaSettings;
use App\Settings\SeoSettings;
use App\Support\DesignSystem\TokenCatalog;
use App\Support\Pwa\SiteThemeColor;
use Tests\Feature\Site\SiteFixtures;

/*
| Site `theme-color` zinciri: SEO ayarı, yoksa panelde seçilmiş PWA rengi, o da yoksa sayfa zemini. Sayfa metası, site manifesti
| ve site çevrimdışı sayfası aynı değeri verir; yönetim yüzeyi PWA ayarını aynen kullanır.
*/

beforeEach(function () {
    SiteFixtures::everywhere(PageKind::Home, '');
});

function setThemeColors(?string $seo, string $pwa): void
{
    app(SeoSettings::class)->fill(['theme_color' => $seo])->save();
    app(PwaSettings::class)->fill(['theme_color' => $pwa])->save();
}

it('gives page, manifest and offline page the same color from the chain', function (?string $seo, string $pwa, string $expected) {
    setThemeColors($seo, $pwa);
    $expected = $expected === 'background' ? app(TokenCatalog::class)->color('color-background') : $expected;

    $html = $this->get('/')->assertOk()->getContent();

    expect(app(SiteThemeColor::class)->resolve())->toBe($expected)
        ->and(substr_count($html, 'name="theme-color"'))->toBe(1)
        ->and($html)->toContain('<meta name="theme-color" content="'.$expected.'">')
        ->and($this->getJson('/manifest.webmanifest')->assertOk()->json('theme_color'))->toBe($expected)
        ->and($this->get(route('pwa.site.offline', [], false))->assertOk()->getContent())->toContain('<meta name="theme-color" content="'.$expected.'">');
})->with([
    'default install' => [null, '#000000', 'background'],
    'chosen app color' => [null, '#123456', '#123456'],
    'search setting wins' => ['#654321', '#123456', '#654321'],
]);

it('leaves the panel manifest on the app setting', function () {
    setThemeColors('#654321', '#000000');

    expect($this->getJson(route('pwa.admin.manifest', [], false))->assertOk()->json('theme_color'))->toBe('#000000');
});

it('renews the service worker when only the search theme color changes', function () {
    setThemeColors(null, '#000000');
    $before = $this->get('/sw.js')->assertOk()->getContent();

    setThemeColors('#654321', '#000000');
    app()->forgetScopedInstances();

    expect($this->get('/sw.js')->assertOk()->getContent())->not->toBe($before);
});
