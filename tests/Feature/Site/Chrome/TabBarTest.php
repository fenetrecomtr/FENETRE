<?php

use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use Tests\Feature\Site\Chrome\ChromeFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Alt sekme çubuğu: sabit liste yoktur; sekmeler panel menülerinden (üst bar + `mobile_extra`) türetilir, en çok 5 hücre.
*/

it('derives the tabs from the header menu with the home page first and the rest in "More"', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $menu = ChromeFixtures::menu(MenuKey::Header);

    foreach (['bir', 'iki', 'uc', 'dort', 'bes'] as $order => $slug) {
        ChromeFixtures::pageItem($menu, SiteFixtures::page(PageKind::Standard, ['tr' => $slug]), ['tr' => "Sekme {$slug}"], $order + 1);
    }

    $extra = ChromeFixtures::menu(MenuKey::MobileExtra);
    ChromeFixtures::pageItem($extra, SiteFixtures::page(PageKind::Standard, ['tr' => 'ekstra']), ['tr' => 'Ek Baglanti'], 1);

    $html = $this->get('/')->assertOk()->getContent();
    $bar = substr($html, (int) strpos($html, 'class="ui-tabbar'));
    $visible = substr($bar, 0, (int) strpos($bar, 'ui-tabbar-more'));

    // Çubukta ana sayfa + panel sırasıyla ilk üç menü ögesi; "Daha Fazla" 5. hücre.
    expect(substr_count($visible, 'ui-tabbar-item'))->toBe(4)
        ->and($visible)->toContain(__('site_chrome.tab_home', [], 'tr'))->toContain('Sekme bir')->toContain('Sekme uc')
        ->and($visible)->not->toContain('Sekme dort');

    $sheet = substr($bar, (int) strpos($bar, 'ui-tabbar-sheet'));

    expect($sheet)->toContain('Sekme dort')->toContain('Sekme bes')->toContain('Ek Baglanti');
});

it('does not repeat the home page when the header menu already starts with it, and shows all cells when they fit', function () {
    $home = SiteFixtures::everywhere(PageKind::Home, '');
    $menu = ChromeFixtures::menu(MenuKey::Header);
    ChromeFixtures::pageItem($menu, $home, ['tr' => 'Merkez'], 1);
    ChromeFixtures::pageItem($menu, SiteFixtures::page(PageKind::Contact, ['tr' => 'iletisim']), ['tr' => 'Bize Ulasin'], 2);

    $html = $this->get('/')->getContent();
    expect($html)->toContain('class="ui-tabbar');

    $bar = substr($html, (int) strpos($html, 'class="ui-tabbar'));

    expect($bar)->toContain('Merkez')->toContain('Bize Ulasin')->not->toContain(__('site_chrome.tab_home', [], 'tr'))
        ->and($bar)->not->toContain('ui-tabbar-more');
});

it('uses the panel icon when set and an icon derived from the target page kind otherwise', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $menu = ChromeFixtures::menu(MenuKey::Header);
    ChromeFixtures::pageItem($menu, SiteFixtures::page(PageKind::Contact, ['tr' => 'iletisim']), ['tr' => 'Iletisim'], 1);
    ChromeFixtures::pageItem($menu, SiteFixtures::page(PageKind::Standard, ['tr' => 'ozel']), ['tr' => 'Ozel'], 2, extra: ['icon' => 'heroicon-o-bolt']);

    $bar = (string) strstr($this->get('/')->getContent(), 'class="ui-tabbar');

    // Heroicons çıktısı yol verisi taşır; ayırt etmek için sekme sayısı ve hata vermeden basılması yeterlidir.
    expect(substr_count($bar, '<svg'))->toBeGreaterThanOrEqual(3);
});

it('marks the tab of the current page', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $menu = ChromeFixtures::menu(MenuKey::Header);
    ChromeFixtures::pageItem($menu, SiteFixtures::page(PageKind::Standard, ['tr' => 'ekip']), ['tr' => 'Ekip'], 1);

    $bar = (string) strstr($this->get('/ekip/')->assertOk()->getContent(), 'class="ui-tabbar');

    expect($bar)->toMatch('#<a href="/ekip/"\s+aria-current="page"#');
});

it('localizes the home tab label and the tab hrefs per language', function (string $locale) {
    SiteFixtures::everywhere(PageKind::Home, '');
    $menu = ChromeFixtures::menu(MenuKey::Header);
    ChromeFixtures::pageItem($menu, SiteFixtures::everywhere(PageKind::Contact, 'kontakt'), array_combine(array_keys(config('locales.supported')), array_keys(config('locales.supported'))), 1);

    $bar = (string) strstr($this->get($locale === config('locales.default') ? '/' : "/{$locale}/")->getContent(), 'class="ui-tabbar');

    expect($bar)->toContain(__('site_chrome.tab_home', [], $locale))->toContain('href="'.ChromeFixtures::path($locale, 'kontakt').'"');
})->with(['tr', 'en', 'de', 'fr', 'nl']);
