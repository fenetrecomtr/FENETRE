<?php

use Tests\Feature\Site\Pricing\PricingFixtures;

/*
| Fiyatlandırma sunumu: her planda özet ve dahil olan temel özellikler, yalnız önerilen planda birincil düğme (teklif usulü
| planlar dahil) ve tek fiyat dipnotu.
*/

beforeEach(function () {
    PricingFixtures::plan('basic', 'Basic', sort: 1, purchasable: false);
    PricingFixtures::plan('pro', 'Pro', featured: true, sort: 2, purchasable: false);
    PricingFixtures::plan('max', 'Max', sort: 3, purchasable: false);
    PricingFixtures::pricingPage();
});

it('marks only the recommended plan with the primary button and writes one footnote', function (string $locale) {
    $prefix = $locale === config('locales.default') ? '' : '/'.$locale;
    $html = $this->get($prefix.'/'.PricingFixtures::PRICING_SLUGS[$locale].'/')->assertOk()->getContent();
    $table = substr($html, (int) strpos($html, 'ui-plan-group'), (int) strrpos($html, 'ui-plan-buy') + 2000 - (int) strpos($html, 'ui-plan-group'));
    $buttons = [];
    preg_match_all('/<a[^>]*class="ui-button[^"]*"[^>]*data-variant="(default|outline)"/', $table, $buttons);

    expect(array_count_values($buttons[1]))->toBe(['outline' => 2, 'default' => 1])
        ->and(substr_count($html, e(__('site_catalog.tax_note', [], $locale))))->toBe(1)
        ->and(substr_count($table, 'class="ui-plan-summary"'))->toBe(3)
        ->and(substr_count($table, e(__('site_catalog.plan.core.sales', [], $locale))))->toBe(3);
})->with(['tr', 'en', 'de', 'fr', 'nl']);
