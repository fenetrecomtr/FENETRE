<?php

use App\Enums\Cms\PageKind;
use App\Enums\Currency;
use App\Site\Routing\SiteUrlGenerator;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Teklif usulü (satın alınamayan) modülde fiyat sızmaz: fiyat satırı olsa bile ana sayfa, modül dizini, modül profili,
| Markdown ikizleri, JSON-LD ve llms-full.txt 5 dilde tutar yazmaz; satın alınabilen modül fiyatını korur.
*/

/** Gizli kalması gereken tutarın iki yerel yazımı. */
const QUOTE_ONLY_AMOUNT = '/7[.,\x{00a0}\x{202f} ]?777[.,]77|7777\.77/u';

beforeEach(function () {
    $currencies = array_map(fn (Currency $currency): string => $currency->value, Currency::cases());
    $prices = array_fill_keys($currencies, ['monthly' => '7777.77', 'yearly' => '7777.77']);
    $open = array_fill_keys($currencies, ['monthly' => '4444.44']);

    $this->locked = PricingFixtures::module('locked', 'Locked', $prices, purchasable: false);
    $this->open = PricingFixtures::module('open', 'Open', $open, sort: 1);

    PricingFixtures::pricingPage();
    SiteFixtures::everywhere(PageKind::Home, '', [['type' => 'module_grid', 'data' => ['show_prices' => true]]]);
    SiteFixtures::everywhere(PageKind::ModulesIndex, 'moduller');
    $this->profile = PricingFixtures::profile($this->locked, array_fill_keys(array_keys(config('locales.supported')), 'locked-module'), 'Locked Module');
});

/** Dilin adres öneki (ana dil öneksiz). */
function localePrefix(string $locale): string
{
    return $locale === config('locales.default') ? '' : '/'.$locale;
}

it('never writes the price of a quote-only module', function (string $locale) {
    $prefix = localePrefix($locale);
    $modulePath = (string) parse_url((string) app(SiteUrlGenerator::class)->url($this->profile, $locale), PHP_URL_PATH);

    foreach ([$prefix.'/', $prefix.'/moduller/', $modulePath] as $path) {
        $html = $this->get($path)->assertOk()->getContent();

        expect(preg_match(QUOTE_ONLY_AMOUNT, $html))->toBe(0, $path);
    }

    foreach ([$prefix.'/index.md', $prefix.'/moduller.md', rtrim($modulePath, '/').'.md'] as $path) {
        $markdown = $this->get($path)->assertOk()->getContent();

        expect(preg_match(QUOTE_ONLY_AMOUNT, $markdown))->toBe(0, $path);
    }

    $directory = html_entity_decode(strip_tags($this->get($prefix.'/moduller/')->getContent()));

    expect($directory)->toContain(__('site_catalog.module.contact_only', [], $locale))
        ->and(preg_match('/4[.,\x{00a0}\x{202f} ]?444[.,]44/u', $directory))->toBe(1, 'the purchasable module keeps its price');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('keeps quote-only prices out of the machine-readable full text', function () {
    $full = $this->get('/llms-full.txt')->assertOk()->getContent();

    expect(preg_match(QUOTE_ONLY_AMOUNT, $full))->toBe(0)
        ->and(preg_match('/4[.,\x{00a0}\x{202f} ]?444[.,]44/u', $full))->toBe(1);
});
