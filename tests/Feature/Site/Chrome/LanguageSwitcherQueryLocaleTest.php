<?php

use App\Enums\Cms\PageKind;
use App\Settings\MonitoringSettings;
use Tests\Feature\Site\SiteFixtures;
use Tests\Support\Billing\BillingFixtures;

/*
| Dili sorguyla seçen alanlarda dil değiştirici: yol dil-nötr kalır, bulunulan dil dahil her giriş aynı sayfanın `?lang=`
| adresidir; imzalı adres başka dile taşınmaz. Hiçbir bağlantı 404 vermez.
*/

beforeEach(function () {
    SiteFixtures::everywhere(PageKind::Home, '');
});

/** @return array<string, string> Dil => dil değiştiricideki adres. */
function switcherLinks(string $html): array
{
    preg_match_all('/<a(?=[^>]*\sdata-locale="([a-z]{2})")(?=[^>]*\shref="([^"]*)")[^>]*>/', $html, $matches, PREG_SET_ORDER);

    return collect($matches)->mapWithKeys(fn (array $match): array => [$match[1] => html_entity_decode($match[2])])->all();
}

it('follows every language link without a 404 on query-locale pages', function (string $address) {
    $links = switcherLinks($this->get($address)->assertOk()->getContent());

    expect(array_keys($links))->toEqualCanonicalizing(['tr', 'en', 'de', 'fr', 'nl']);

    foreach ($links as $locale => $href) {
        expect($href)->toContain('lang='.$locale)->not->toStartWith("/{$locale}/");
        $this->get($href)->assertOk();
    }
})->with(['/checkout', '/support', '/support/received']);

it('keeps the plan selection of the checkout across languages', function () {
    $plan = BillingFixtures::plan();

    $links = switcherLinks($this->get(route('billing.checkout', ['plan' => $plan->code, 'period' => 'yearly'], false))->assertOk()->getContent());

    expect(array_keys($links))->toEqualCanonicalizing(['tr', 'en', 'de', 'fr', 'nl']);

    foreach ($links as $locale => $href) {
        expect($href)->toStartWith('/checkout?')->toContain('plan='.$plan->code)->toContain('period=yearly')->toContain('lang='.$locale);
    }
});

it('links the sign-in screen to its own address in every language', function () {
    $links = switcherLinks($this->get('/giris/')->assertOk()->getContent());

    expect($links)->toBe(['tr' => '/giris/', 'en' => '/en/login/', 'de' => '/de/anmelden/', 'fr' => '/fr/connexion/', 'nl' => '/nl/inloggen/']);
});

it('keeps the status page switcher on the status page', function () {
    $settings = app(MonitoringSettings::class);
    $settings->enabled = true;
    $settings->public_status_enabled = true;
    $settings->save();

    $links = switcherLinks($this->get('/status')->assertOk()->getContent());

    expect(array_keys($links))->toEqualCanonicalizing(['tr', 'en', 'de', 'fr', 'nl']);

    foreach ($links as $locale => $href) {
        expect($href)->toBe('/status?lang='.$locale);
        $this->get($href)->assertOk();
    }
});
