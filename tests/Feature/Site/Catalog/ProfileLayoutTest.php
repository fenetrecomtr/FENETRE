<?php

use App\Enums\Cms\PageKind;
use App\Enums\Currency;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\PageTranslation;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Modül profili ve modül dizini yerleşimi: giriş bloğu sayfanın tepesinde tek H1'i basar; teklif usulü modülde fiyat kartı
| yoktur; dizin giriş metni ve kapanış çağrısı taşır, her satırda aynı etiketi yinelemez.
*/

beforeEach(function () {
    $prices = array_fill_keys(array_map(fn (Currency $currency): string => $currency->value, Currency::cases()), ['monthly' => '100.00']);
    $this->paid = PricingFixtures::module('paid', 'Paid', $prices);
    $this->locked = PricingFixtures::module('locked', 'Locked', purchasable: false, sort: 1);
    PricingFixtures::pricingPage();
    SiteFixtures::everywhere(PageKind::ModulesIndex, 'moduller');
    $slugs = fn (string $slug): array => array_fill_keys(array_keys(config('locales.supported')), $slug);
    $this->paidProfile = PricingFixtures::profile($this->paid, $slugs('paid-module'), 'Paid Module');
    $this->lockedProfile = PricingFixtures::profile($this->locked, $slugs('locked-module'), 'Locked Module');
});

/** Profilin her dildeki blok akışını değiştirir. */
function profileBlocks(object $profile, array $blocks): void
{
    CatalogProfileTranslation::query()->where('profile_id', $profile->getKey())->get()
        ->each(fn (CatalogProfileTranslation $translation) => $translation->update(['blocks' => $blocks]));
}

it('draws the entry block first with the only H1 and no second region of the same name', function (string $prefix) {
    profileBlocks($this->paidProfile, [
        ['type' => 'hero', 'data' => ['title' => 'Paid Module', 'subtitle' => 'Hero subtitle']],
        ['type' => 'rich_text', 'data' => ['body' => '<p>Body copy</p>']],
    ]);

    $html = $this->get($prefix.'/moduller/paid-module/')->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and(strpos($html, 'data-section="hero'))->toBeLessThan(strpos($html, 'ui-split-aside'))
        ->and(strpos($html, 'ui-split-aside'))->toBeLessThan(strpos($html, 'Body copy'))
        ->and($html)->not->toMatch('#aria-label="Paid Module (tr|en|de|fr|nl)"#')
        ->not->toContain('Paid Module summary</p>');
})->with(['', '/en', '/de', '/fr', '/nl']);

it('keeps a single H1 when the entry block is outside its window', function () {
    profileBlocks($this->paidProfile, [['type' => 'hero', 'data' => ['title' => 'Hidden hero', 'visible_from' => now()->addWeek()->toDateTimeString()]]]);

    $html = $this->get('/moduller/paid-module/')->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)->and($html)->not->toContain('Hidden hero');
});

it('shows no price card for a quote-only module and keeps its status and action in the heading', function () {
    $html = $this->get('/moduller/locked-module/')->assertOk()->getContent();

    expect($html)->not->toContain('ui-split-aside')
        ->toContain(__('site_catalog.module.status.contact'))
        ->toContain('ui-page-header-actions')
        ->and($this->get('/moduller/paid-module/')->getContent())->toContain('ui-split-aside');
});

it('gives the module directory an introduction and a closing call in five languages', function (string $locale) {
    // Giriş metni, sayfanın kendi özeti yoksa basılır.
    PageTranslation::query()->update(['summary' => null]);
    $prefix = $locale === config('locales.default') ? '' : '/'.$locale;
    $text = html_entity_decode(strip_tags($this->get($prefix.'/moduller/')->assertOk()->getContent()), ENT_QUOTES);

    expect($text)->toContain(__('site_catalog.module_grid.intro', [], $locale))
        ->toContain(__('site_catalog.module_grid.cta_title', [], $locale));
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('does not repeat the same label on every directory row', function () {
    $this->paid->update(['is_purchasable' => false]);

    $html = $this->get('/moduller/')->assertOk()->getContent();

    expect($html)->not->toContain('ui-section-services-index-meta');
});
