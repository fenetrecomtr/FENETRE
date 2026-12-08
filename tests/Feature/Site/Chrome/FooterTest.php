<?php

use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Settings\GeneralSettings;
use App\Site\Settings\SiteSettings;
use Tests\Feature\Site\Chrome\ChromeFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Alt bilgi: sütunlar, yasal bağlantılar, sosyal bağlantılar, iletişim ve telif; hepsi panelden gelir, telif yer tutucuları çözülür.
*/

it('builds the footer columns, legal strip and contact lines from the panel data', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $features = SiteFixtures::page(PageKind::Standard, ['tr' => 'ozellikler'], title: 'Özellikler');
    $privacy = SiteFixtures::page(PageKind::Privacy, ['tr' => 'gizlilik'], title: 'Gizlilik');
    ChromeFixtures::pageItem(ChromeFixtures::menu(MenuKey::FooterProduct), $features, ['tr' => 'Tüm Özellikler'], 1);
    ChromeFixtures::pageItem(ChromeFixtures::menu(MenuKey::FooterLegal), $privacy, ['tr' => 'Gizlilik Politikası'], 1);

    $general = app(GeneralSettings::class);
    $general->phone = '+90 555 000 00 00';
    $general->support_email = 'destek@example.org';
    $general->address = "Örnek Mah. 1. Sok.\nİstanbul";
    $general->save();

    $site = app(SiteSettings::class);
    $site->footer_text = ['tr' => 'Kısa tanıtım metni.'];
    $site->social_links = ['linkedin' => 'https://linkedin.example.org/acme', 'x' => 'javascript:alert(1)'];
    $site->save();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('ui-footer-column')
        ->toContain('Tüm Özellikler')->toContain('href="/ozellikler/"')
        ->toContain(__('site.chrome.footer_product', [], 'tr'))
        ->toContain('Gizlilik Politikası')->toContain('href="/gizlilik/"')
        ->toContain('Kısa tanıtım metni.')
        ->toContain('href="tel:+905550000000"')->toContain('+90 555 000 00 00')
        ->toContain('href="mailto:destek@example.org"')
        ->toContain('Örnek Mah. 1. Sok.<br>')->toContain('İstanbul')
        ->toContain('https://linkedin.example.org/acme')->toContain('LinkedIn')
        ->not->toContain('javascript:alert');
});

it('resolves the copyright placeholders and falls back to the localized default text', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $site = app(SiteSettings::class);
    $site->copyright_text = ['tr' => '(c) %year% %site_name% Tüm hakları saklıdır'];
    $site->save();
    $general = app(GeneralSettings::class);
    $general->site_name = 'Acme Portal';
    $general->save();

    $custom = $this->get('/')->getContent();

    expect($custom)->toContain('(c) '.now()->year.' Acme Portal Tüm hakları saklıdır')->not->toContain('%year%');

    $site->copyright_text = [];
    $site->save();

    expect($this->get('/')->getContent())->toContain(__('site.chrome.copyright_default', ['year' => now()->year, 'site' => 'Acme Portal'], 'tr'));
});

it('omits empty footer pieces instead of printing blank columns or contact rows', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $general = app(GeneralSettings::class);
    $general->phone = null;
    $general->support_email = null;
    $general->address = null;
    $general->save();

    $html = $this->get('/')->getContent();

    expect($html)->not->toContain('ui-footer-contact')->not->toContain('ui-footer-column');
});

it('localizes the footer column titles and legal labels in every language', function (string $locale) {
    SiteFixtures::everywhere(PageKind::Home, '');
    $page = SiteFixtures::everywhere(PageKind::Standard, 'bilgi');
    $labels = array_map(fn (string $code): string => "Bilgi {$code}", array_combine(array_keys(config('locales.supported')), array_keys(config('locales.supported'))));
    ChromeFixtures::pageItem(ChromeFixtures::menu(MenuKey::FooterCompany), $page, $labels, 1);

    $html = $this->get($locale === config('locales.default') ? '/' : "/{$locale}/")->assertOk()->getContent();

    expect($html)->toContain("Bilgi {$locale}")
        ->toContain('>'.__('site.chrome.footer_company', [], $locale).'<')
        ->toContain('href="'.ChromeFixtures::path($locale, 'bilgi').'"');
})->with(['tr', 'en', 'de', 'fr', 'nl']);
