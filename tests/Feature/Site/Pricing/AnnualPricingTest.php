<?php

use App\Enums\Billing\ItemKind;
use App\Models\Cms\Page;
use App\Site\Catalog\AnnualPricing;
use App\Site\Catalog\Data\AnnualSaving;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\SiteUrlGenerator;
use Tests\Feature\Site\Pricing\PricingFixtures;

/*
| Yıllık ödemenin değeri saklı fiyatlardan türer: yalnız fark pozitifken yazılır; tasarruf ve yüzde aşağı, aylık karşılık
| yukarı yuvarlanır.
*/

/** @param  array<string, array<string, string>>  $prices */
function annualFor(string $code, array $prices): ?AnnualSaving
{
    $plan = PricingFixtures::plan($code, ucfirst($code), $prices);

    return app(AnnualPricing::class)->for(new SiteContext('en', 'pricing'), ItemKind::Plan, $plan->getKey());
}

it('derives the saving and monthly equivalent without ever overstating them', function () {
    // 12 x 100,00 - 1000,00 = 200,00; 1000,00 / 12 = 83,333... -> yukarı 83,34; %16,66 -> aşağı 16.
    $annual = annualFor('basic', ['TRY' => ['monthly' => '100.0000', 'yearly' => '1000.0000']]);

    expect($annual)->not->toBeNull()
        ->and($annual->saving)->toContain('200.00')
        ->and($annual->monthlyEquivalent)->toContain('83.34')
        ->and($annual->percent)->toBe(16)
        ->and($annual->note)->toContain('83.34')->toContain('200.00');
});

it('derives the saving from the same rounded prices the visitor is shown', function () {
    // Fiyat defteri 10,0099 tutarını 10,01 gösterir: 12 x 10,01 - 100,00 = 20,12.
    expect(annualFor('fraction', ['TRY' => ['monthly' => '10.0099', 'yearly' => '100.0000']])->saving)->toContain('20.12');
});

it('writes nothing without a positive difference or without both prices', function (array $prices) {
    expect(annualFor('flat', $prices))->toBeNull();
})->with([
    'equal' => [['TRY' => ['monthly' => '100.00', 'yearly' => '1200.00']]],
    'dearer' => [['TRY' => ['monthly' => '100.00', 'yearly' => '1300.00']]],
    'below one cent' => [['TRY' => ['monthly' => '100.0000', 'yearly' => '1199.9950']]],
    'monthly only' => [['TRY' => ['monthly' => '100.00']]],
]);

it('shows the annual value under the price and in the period option in all five languages', function (string $locale) {
    $plan = PricingFixtures::plan('basic', 'Basic', ['TRY' => ['monthly' => '100.00', 'yearly' => '1000.00']], featured: true);
    PricingFixtures::pricingPage();
    $path = app(SiteUrlGenerator::class)->path(Page::query()->firstOrFail(), $locale);

    $html = html_entity_decode($this->get($path)->assertOk()->getContent(), ENT_QUOTES);
    $option = __('site_catalog.annual.option', ['period' => __('catalog.periods.yearly', [], $locale), 'percent' => 16], $locale);

    // Teklif satırı dilin kendi biçimiyle yazılmış gerçek tutarları taşır (aylık 83,34 yukarı, tasarruf 200,00).
    $annual = app(AnnualPricing::class)->for(new SiteContext($locale, 'pricing'), ItemKind::Plan, $plan->getKey());
    $offer = html_entity_decode((string) $annual?->note, ENT_QUOTES);

    expect($html)->toContain($option)
        ->and($annual?->monthlyEquivalent)->toContain('83')->and($annual?->saving)->toContain('200')
        ->and($offer)->toContain((string) $annual->monthlyEquivalent)->toContain((string) $annual->saving)
        ->and($html)->toContain($offer);
})->with(['tr', 'en', 'de', 'fr', 'nl']);
