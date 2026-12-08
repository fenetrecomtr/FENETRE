<?php

use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Models\Cms\Menu;
use Tests\Feature\Cms\CmsFixtures;
use Tests\Feature\Site\Chrome\ChromeFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Üst bar menüsü: panelden gelen iki seviyeli menü, çocuklardaki `label` türüne göre geniş (mega) ya da küçük menüye
| dönüşür; aktif öge işaretlenir; o dilde yayımda olmayan hedefler düşer.
*/

/** Hizmetler kökü, iki başlıklı grup, bir CTA çocuk ve açıklamalı/ikonlu çocuklarla geniş menü kurar. */
function megaMenuFixture(): array
{
    SiteFixtures::everywhere(PageKind::Home, '');
    $root = SiteFixtures::page(PageKind::Standard, ['tr' => 'hizmetler', 'en' => 'services']);
    $web = SiteFixtures::page(PageKind::Standard, ['tr' => 'web', 'en' => 'web-en'], title: 'Web Yazılımı');
    $mobile = SiteFixtures::page(PageKind::Standard, ['tr' => 'mobil', 'en' => 'mobile'], title: 'Mobil Uygulama');
    $cloud = SiteFixtures::page(PageKind::Standard, ['tr' => 'bulut'], title: 'Bulut');

    $menu = ChromeFixtures::menu(MenuKey::Header);
    $parent = ChromeFixtures::pageItem($menu, $root, ['tr' => 'Hizmetlerimiz', 'en' => 'Services'], 1);
    ChromeFixtures::pageItem($menu, $web, [], 2, $parent, ['description' => ['tr' => 'Kurumsal siteler'], 'icon' => 'heroicon-o-cube']);
    ChromeFixtures::heading($menu, $parent, ['tr' => 'Uygulamalar', 'en' => 'Apps'], 3);
    ChromeFixtures::pageItem($menu, $mobile, [], 4, $parent, ['icon' => 'heroicon-o-device-phone-mobile']);
    ChromeFixtures::pageItem($menu, $cloud, [], 5, $parent);
    $menu->items()->create(['type' => 'url', 'url' => 'https://destek.example.org/teklif', 'label' => ['tr' => 'Teklif Al', 'en' => 'Get Quote'], 'sort_order' => 6, 'parent_id' => $parent->getKey(), 'is_cta' => true]);

    return compact('root', 'web', 'mobile', 'cloud', 'menu', 'parent');
}

it('turns a menu with heading children into a mega menu: headings open groups, descriptions and icons carry over', function () {
    megaMenuFixture();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('data-kind="mega"')
        ->toMatch('/class="ui-mega-group-title" id="[^"]+">Uygulamalar</')
        ->toContain('Kurumsal siteler')
        ->toContain('href="/web/"')->toContain('href="/mobil/"')
        ->toContain('Web Yazılımı')
        ->toContain('ui-mega-link-icon');

    // Başlıktan önceki çocuk başlıksız ilk gruba, başlıktan sonrakiler o başlığın grubuna girer.
    expect(strpos($html, 'href="/web/"'))->toBeLessThan(strpos($html, 'ui-mega-group-title" id='))
        ->and(strpos($html, 'ui-mega-group-title" id='))->toBeLessThan(strpos($html, 'href="/mobil/"'));
});

it('builds the bottom strip from cta children and a view-all link to the root address', function () {
    megaMenuFixture();

    $html = $this->get('/')->getContent();

    expect($html)->toContain('ui-mega-foot')
        ->toContain('https://destek.example.org/teklif')
        ->toContain('Tümünü Gör');

    // CTA çocuk gruplara girmez: yalnız alt şeritte bir kez görünür.
    expect(substr_count($html, 'https://destek.example.org/teklif'))->toBe(2); // masaüstü şeridi + mobil panel
});

it('renders a small dropdown with the parent as its first entry when no child is a heading', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $root = SiteFixtures::page(PageKind::Standard, ['tr' => 'kurumsal']);
    $about = SiteFixtures::page(PageKind::Standard, ['tr' => 'hakkimizda']);
    $menu = ChromeFixtures::menu(MenuKey::Header);
    $parent = ChromeFixtures::pageItem($menu, $root, ['tr' => 'Kurumsal'], 1);
    ChromeFixtures::pageItem($menu, $about, ['tr' => 'Hakkımızda'], 2, $parent);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('data-kind="menu"')->toContain('ui-nav-menu')->not->toContain('data-kind="mega"')
        ->and(strpos($html, 'href="/kurumsal/"'))->toBeLessThan(strpos($html, 'href="/hakkimizda/"'));
});

it('marks the item of the current page, and its parent disclosure, with aria-current and data-active', function () {
    megaMenuFixture();

    $html = $this->get('/mobil/')->assertOk()->getContent();

    expect($html)->toMatch('#<a href="/mobil/"\s+aria-current="page"#')
        ->and($html)->toContain('data-active');
});

it('drops items whose target is not published in the language and falls back to the target title for empty labels', function () {
    megaMenuFixture();

    $en = $this->get('/en/')->assertOk()->getContent();

    // `bulut` yalnız Türkçe yayımda: İngilizce menüde yok. Etiketsiz `web` çocuğu hedef başlığıyla gelir.
    expect($en)->not->toContain('Bulut')->not->toContain('href="/en/bulut/"')
        ->toContain('Services')->toContain('Apps')->toContain('Get Quote')
        ->toContain('href="/en/web-en/"');
});

it('shows a draft or unpublished target nowhere, even in the language where the page exists as a draft', function () {
    megaMenuFixture();
    $draft = CmsFixtures::page(PageKind::Standard, ['tr' => 'taslak'], published: false);
    $menu = Menu::query()->where('key', MenuKey::Header->value)->first();
    ChromeFixtures::pageItem($menu, $draft, ['tr' => 'Taslak Sayfa'], 9);

    expect($this->get('/')->getContent())->not->toContain('Taslak Sayfa');
});

it('skips inactive menu items and keeps the panel order', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $a = SiteFixtures::page(PageKind::Standard, ['tr' => 'a-sayfa']);
    $b = SiteFixtures::page(PageKind::Standard, ['tr' => 'b-sayfa']);
    $menu = ChromeFixtures::menu(MenuKey::Header);
    ChromeFixtures::pageItem($menu, $b, ['tr' => 'Ikinci'], 2);
    ChromeFixtures::pageItem($menu, $a, ['tr' => 'Birinci'], 1);
    ChromeFixtures::pageItem($menu, $a, ['tr' => 'Pasif'], 3, extra: ['is_active' => false]);

    $html = $this->get('/')->getContent();

    expect($html)->not->toContain('Pasif')
        ->and(strpos($html, 'Birinci'))->toBeLessThan(strpos($html, 'Ikinci'));
});

it('pulls a childless root item flagged as call to action out of the menu row into the header actions', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $contact = SiteFixtures::page(PageKind::Contact, ['tr' => 'iletisim']);
    $menu = ChromeFixtures::menu(MenuKey::Header);
    ChromeFixtures::pageItem($menu, $contact, ['tr' => 'Bize Ulaşın'], 1, extra: ['is_cta' => true]);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('Bize Ulaşın')
        ->toContain('data-variant="outline"')
        ->not->toMatch('#<li><a href="/iletisim/"[^>]*ui-nav-link#');
});

it('renders the menu without any script: plain links and details elements carry the whole navigation', function () {
    megaMenuFixture();

    $html = $this->get('/')->getContent();

    // Gezinti bağlantıları sunucuda basılır; Alpine yalnız iyileştirir (satır içi ifade ve gizleme yok).
    expect($html)->toContain('<details')->toContain('<summary')
        ->not->toContain('x-show')->not->toContain('x-if')->not->toContain('x-cloak')
        ->and(preg_match_all('#<a [^>]*href="/web/"#', $html))->toBeGreaterThanOrEqual(1);
});

it('resolves every locale of the mega menu with its own labels and localized hrefs', function (string $locale) {
    SiteFixtures::everywhere(PageKind::Home, '');
    $root = SiteFixtures::everywhere(PageKind::Standard, 'hub');
    $child = SiteFixtures::everywhere(PageKind::Standard, 'detay');
    $labels = array_combine(array_keys(config('locales.supported')), array_map(fn (string $code): string => "Kok {$code}", array_keys(config('locales.supported'))));
    $headings = array_map(fn (string $label): string => str_replace('Kok', 'Baslik', $label), $labels);

    $menu = ChromeFixtures::menu(MenuKey::Header);
    $parent = ChromeFixtures::pageItem($menu, $root, $labels, 1);
    ChromeFixtures::heading($menu, $parent, $headings, 2);
    ChromeFixtures::pageItem($menu, $child, $labels, 3, $parent);

    $html = $this->get($locale === config('locales.default') ? '/' : "/{$locale}/")->assertOk()->getContent();

    expect($html)->toContain("Kok {$locale}")
        ->toContain("Baslik {$locale}")
        ->toContain('href="'.ChromeFixtures::path($locale, 'detay').'"')
        ->toContain('<html lang="'.$locale.'"');
})->with(['tr', 'en', 'de', 'fr', 'nl']);
