<?php

use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Settings\GeneralSettings;
use Tests\Feature\Site\Chrome\ChromeFixtures;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Her sayfanın bir çıkışı ve tutarlı bir başlık düzeni vardır: hata sayfaları ana sayfa ve arama sunar, karşılaştırma boş
| durumu yönlendirir, yayımda olmayan sayfa alt bilgiye basılmaz, giriş bloklu iç sayfada ekmek kırıntısı bulunur ve
| hakkımızda sayfası şirket bilgilerinden sonra çağrıyla biter.
*/

it('offers home and search on the plain error page in the request language without the database', function (string $locale) {
    app()->setLocale($locale);
    $prefix = $locale === config('locales.default') ? '' : '/'.$locale;

    $html = view('errors.partials.page', ['status' => 404])->render();

    expect($html)->toContain('href="'.$prefix.'/"')
        ->toContain('href="'.$prefix.'/'.trans('site.system_slugs.search').'/"')
        ->toContain(e(__('site_system_surfaces.errors.home')));
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('points an empty comparison to pricing and contact', function () {
    PricingFixtures::pricingPage();
    SiteFixtures::everywhere(PageKind::Contact, 'iletisim');
    SiteFixtures::everywhere(PageKind::Compare, 'karsilastirma', [['type' => 'compare_table', 'data' => []]]);

    $html = $this->get('/karsilastirma/')->assertOk()->getContent();

    expect($html)->toContain('ui-empty')
        ->toContain('href="/fiyatlar/"')
        ->toContain(e(__('site_catalog.compare.empty_pricing', [], 'tr')))
        ->toContain('href="/iletisim/"');
});

it('does not print a footer link to an unpublished page', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $privacy = SiteFixtures::page(PageKind::Privacy, ['tr' => 'gizlilik'], title: 'Gizlilik');
    ChromeFixtures::pageItem(ChromeFixtures::menu(MenuKey::FooterLegal), $privacy, ['tr' => 'Gizlilik Politikası'], 1);
    $privacy->translations()->where('locale', 'tr')->firstOrFail()->forceFill(['status' => PublishStatus::Draft])->save();

    $this->get('/')->assertOk()->assertDontSee('href="/gizlilik/"', false);
});

it('keeps a breadcrumb on an inner page that opens with a hero', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::everywhere(PageKind::Standard, 'ozel', [['type' => 'hero', 'data' => ['title' => 'Giriş']]]);

    $html = $this->get('/ozel/')->assertOk()->getContent();

    expect($html)->toContain('ui-entry-crumbs')->toContain('class="ui-breadcrumb"')
        ->and($this->get('/')->getContent())->not->toContain('ui-entry-crumbs');
});

it('ends the about page with its call to action, after the company details with a readable phone', function () {
    $general = app(GeneralSettings::class);
    $general->phone = '+905550000000';
    $general->save();
    SiteFixtures::everywhere(PageKind::About, 'hakkimizda', [
        ['type' => 'rich_text', 'data' => ['body' => '<p>Hikaye</p>']],
        ['type' => 'cta_banner', 'data' => ['title' => 'Kapanış Çağrısı', 'buttons' => [['label' => 'Yaz', 'url' => '/iletisim/', 'style' => 'primary']]]],
    ]);

    $html = $this->get('/hakkimizda/')->assertOk()->getContent();

    expect($html)->toContain('href="tel:+905550000000"')->toContain('+90 555 000 00 00')
        ->and(strpos($html, 'about-entity-title'))->toBeLessThan(strpos($html, 'Kapanış Çağrısı'))
        ->and(substr_count($html, 'Kapanış Çağrısı'))->toBe(1);
});

it('prints a module directory title once and marks modules with icons', function () {
    PricingFixtures::module('hr', 'Human Resources');
    PricingFixtures::module('custom_pack', 'Custom Pack', sort: 1);
    SiteFixtures::page(PageKind::ModulesIndex, ['tr' => 'moduller'], title: __('site_catalog.module_grid.title', [], 'tr'));

    $html = $this->get('/moduller/')->assertOk()->getContent();

    expect(substr_count($html, 'ui-section-services-index-heading'))->toBe(1)
        ->and($html)->toContain('ui-section-services-index-heading ui-sr-only')
        ->and(preg_match('/<span class="ui-section-services-index-mark" aria-hidden="true">\s*<svg/', $html))->toBe(1)
        ->and(preg_match('/<span class="ui-section-services-index-mark" aria-hidden="true">\s*2\s*<\/span>/', $html))->toBe(1);
});
