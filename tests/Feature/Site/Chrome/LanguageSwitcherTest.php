<?php

use App\Enums\Cms\PageKind;
use App\Site\Rendering\Chrome\LanguageList;
use Tests\Feature\Site\SiteFixtures;

/*
| Dil değiştirici: bulunulan sayfanın her dildeki karşılığına gider; çevirisi olmayan dilde o dilin ana sayfasına düşer ve
| bunu görünür biçimde belirtir. Tercih çerezinin adı yapılandırmadan gelir.
*/

it('links each language to the translation of the current page with hreflang and marks the current one', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about', 'de' => 'ueber-uns']);

    $html = $this->get('/en/about/')->assertOk()->getContent();

    expect($html)->toMatch('#<a href="/hakkimizda/"(?=[^>]*\shreflang="tr")(?=[^>]*\srel="alternate")#')
        ->toMatch('#<a href="/en/about/"(?=[^>]*\sdata-current="true")(?=[^>]*\saria-current="true")#')
        ->toMatch('#<a href="/de/ueber-uns/"(?=[^>]*\shreflang="de")#');
});

it('falls back to the language home with a visible explanation where the page has no translation', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about']);

    $html = $this->get('/hakkimizda/')->getContent();

    expect($html)->toMatch('#<a href="/de/"[^>]*data-fallback="true"#')
        ->toMatch('#<a href="/en/about/"[^>]*data-fallback="false"#')
        ->toContain(__('ds_navigation.language.unavailable', [], 'tr'));
});

it('stores the chosen language under the configured cookie name, which carries no brand', function () {
    SiteFixtures::everywhere(PageKind::Home, '');

    $html = $this->get('/')->getContent();

    expect($html)->toContain('data-remember="'.config('site_chrome.language_cookie').'"')
        ->and(config('site_chrome.language_cookie'))->not->toContain(strtolower(explode('.', basename(base_path()))[0]));

    config(['site_chrome.language_cookie' => 'dil_tercihi']);

    expect($this->get('/')->getContent())->toContain('data-remember="dil_tercihi"');
});

it('points every language but the current one to its root where the page has no alternates', function () {
    $items = app(LanguageList::class)->build([], 'tr', '/arama/');
    $byLocale = array_column($items, null, 'locale');

    expect($byLocale['tr'])->toMatchArray(['href' => '/arama/', 'current' => true, 'translated' => true])
        ->and($byLocale['en'])->toMatchArray(['href' => '/en/', 'current' => false, 'translated' => false])
        ->and($byLocale['nl']['href'])->toBe('/nl/');
});

it('renders the language list for every locale with the current language selected', function (string $locale) {
    SiteFixtures::everywhere(PageKind::Home, '');
    $root = $locale === config('locales.default') ? '/' : "/{$locale}/";

    $html = $this->get($root)->assertOk()->getContent();

    expect($html)->toMatch('#<a href="'.preg_quote($root, '#').'"[^>]*data-locale="'.$locale.'"[^>]*data-current="true"#');
})->with(['tr', 'en', 'de', 'fr', 'nl']);
