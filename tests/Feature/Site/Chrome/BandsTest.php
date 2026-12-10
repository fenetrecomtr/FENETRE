<?php

use App\Enums\Cms\PageKind;
use App\Site\Settings\SiteSettings;
use Tests\Feature\Site\SiteFixtures;

/*
| Kabuk bantları: onay (çerez) bandı, dil önerisi, PWA yükleme istemi ve durum şeridi.
*/

it('prints the consent banner only when the panel switches it to banner mode', function () {
    SiteFixtures::everywhere(PageKind::Home, '');

    expect($this->get('/')->getContent())->not->toContain('ui-consent');

    $settings = app(SiteSettings::class);
    $settings->consent_mode = 'banner';
    $settings->save();

    $html = $this->get('/')->getContent();

    expect($html)->toContain('ui-consent')
        ->toContain('data-cookie="'.config('site_chrome.consent_cookie').'"')
        ->toContain(__('site_chrome.consent.accept', [], 'tr'))->toContain(__('site_chrome.consent.decline', [], 'tr'))
        ->toMatch('#<section[^>]*ui-consent[^>]*hidden#')
        ->toContain('data-consent="granted"')->toContain('data-consent="denied"');
});

it('links the cookie policy page from the consent banner and localizes the texts', function (string $locale) {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::everywhere(PageKind::Cookies, 'cerezler');
    $settings = app(SiteSettings::class);
    $settings->consent_mode = 'banner';
    $settings->save();

    $html = $this->get($locale === 'tr' ? '/' : "/{$locale}/")->getContent();
    $policy = $locale === 'tr' ? '/cerezler/' : "/{$locale}/cerezler/";

    expect($html)->toContain('class="ui-consent-policy" href="'.$policy.'"')
        ->toContain(__('site_chrome.consent.title', [], $locale))
        ->toContain(__('site_chrome.consent.policy', [], $locale));
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('offers a language suggestion only on the default language root, for languages the page really has', function () {
    SiteFixtures::page(PageKind::Home, ['tr' => '', 'en' => '', 'de' => '']);
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about']);

    $home = $this->get('/')->getContent();

    expect($home)->toContain('class="ui-lang-suggest"')
        ->toContain('data-cookie="'.config('site_chrome.language_cookie').'"')->toContain('data-default="tr"')
        ->toContain('data-locale="en"')->toContain('data-locale="de"')
        ->not->toMatch('#ui-lang-suggest-item[^>]*data-locale="fr"#')
        ->toContain(__('ds_navigation.language_suggest.message', [], 'en'))->toContain(__('ds_navigation.language_suggest.message', [], 'de'));

    preg_match('#<div class="ui-lang-suggest-item"[^>]*data-locale="en"[^>]*>(.*?)</div>#s', $home, $english);

    expect($english[1])->toContain('href="/en/"')->toContain('hreflang="en"')->toContain(__('ds_navigation.language_suggest.action', [], 'en'));

    // Suggestions never redirect: the page itself answers 200 for any cookie; other pages and other roots carry none.
    expect($this->withUnencryptedCookie(config('site_chrome.language_cookie'), 'en')->get('/')->assertOk()->getContent())->toContain('ui-lang-suggest')
        ->and($this->get('/hakkimizda/')->getContent())->not->toContain('ui-lang-suggest"')
        ->and($this->get('/en/')->getContent())->not->toContain('class="ui-lang-suggest"');
});

it('carries the install prompt and the status banner on every page without printing them visibly', function () {
    SiteFixtures::everywhere(PageKind::Home, '');

    $html = $this->get('/')->getContent();

    expect($html)->toContain('x-data="installPrompt"')->toMatch('#data-install-card hidden#')
        ->toContain('x-data="statusBanner"')->toMatch('#data-status-inner hidden#');
});
