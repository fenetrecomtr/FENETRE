<?php

use App\Models\Cms\PageTranslation;
use App\Site\Settings\SiteSettings;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Fiyat sayfası: tutar doğruluğu (kuruş, yuvarlama, çoklu para birimi), sorgu doğrulaması, seçici görünürlüğü,
| kanonik adres, ödeme bağlantısı parametreleri, 404 ve 5 dil.
*/

beforeEach(function () {
    $this->basic = PricingFixtures::plan('basic', 'Basic', ['TRY' => ['monthly' => '1000.00', 'yearly' => '10000.00'], 'USD' => ['monthly' => '30.00', 'yearly' => '300.00']], sort: 1);
    $this->pro = PricingFixtures::plan('pro', 'Pro', ['TRY' => ['monthly' => '2499.995'], 'USD' => ['monthly' => '79.99']], featured: true, sort: 2);
    PricingFixtures::pricingPage();
});

it('renders prices in the locale default currency with one H1', function (string $url, string $needle) {
    $html = $this->get($url)->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html))))->toContain($needle);
})->with([
    'tr TRY' => ['/fiyatlar/', '1.000'],
    'en USD' => ['/en/pricing/', '$30.00'],
    'de EUR falls back to TRY' => ['/de/preise/', '1.000,00'],
    'fr EUR falls back to TRY' => ['/fr/tarifs/', '1 000,00'],
    'nl EUR falls back to TRY' => ['/nl/prijzen/', '1.000,00'],
]);

it('honours a valid currency query and ignores an invalid one', function () {
    $usd = $this->get('/fiyatlar/?currency=USD')->assertOk()->getContent();
    $bogus = $this->get('/fiyatlar/?currency=XXX&period=weekly')->assertOk()->getContent();
    $default = $this->get('/fiyatlar/')->assertOk()->getContent();

    expect($usd)->toContain('30,00')->and($bogus)->toBe($default);
});

it('keeps the canonical queryless whatever the selection', function () {
    $this->get('/fiyatlar/?currency=USD&period=yearly&page=3')->assertNotFound();

    $html = $this->get('/fiyatlar/?currency=USD&period=yearly')->assertOk()->getContent();

    expect(SiteFixtures::canonical($html))->toBe(SiteFixtures::url('/fiyatlar/'));
});

it('shows the switchers when enabled', function () {
    $html = $this->get('/fiyatlar/')->getContent();

    expect($html)->toContain('name="currency"')->toContain('name="period"');
});

it('hides the switchers and ignores the query when disabled', function () {
    $settings = app(SiteSettings::class);
    $settings->show_currency_switcher = false;
    $settings->show_period_switcher = false;
    $settings->save();

    $html = $this->get('/fiyatlar/?currency=USD')->getContent();

    expect($html)->not->toContain('name="currency"')->not->toContain('name="period"')->not->toContain('30,00');
});

it('links the call to action to the checkout route with plan, period and currency', function () {
    $html = $this->get('/fiyatlar/?currency=USD&period=yearly')->getContent();

    expect($html)->toContain('plan=basic')->toContain('currency=USD')->toContain('period=yearly');
});

it('rounds amounts half up to the currency scale', function () {
    $html = html_entity_decode(strip_tags($this->get('/fiyatlar/')->getContent()));

    expect($html)->toContain('2.500,00');
});

it('omits inactive plans', function () {
    PricingFixtures::plan('hidden', 'Hidden', ['TRY' => ['monthly' => '1.00']], active: false);

    $this->get('/fiyatlar/')->assertOk()->assertDontSee('Hidden');
});

it('renders no buy link for a plan without a price in the selected currency', function () {
    PricingFixtures::plan('usdless', 'Usdless', ['TRY' => ['monthly' => '5.00']], sort: 3);

    $html = $this->get('/fiyatlar/?currency=USD')->assertOk()->getContent();

    expect($html)->toContain('plan=basic')->not->toContain('plan=usdless');
});

it('returns 404 when the pricing page is unpublished', function () {
    PageTranslation::query()->update(['status' => 'draft']);

    $this->get('/fiyatlar/')->assertNotFound();
});
