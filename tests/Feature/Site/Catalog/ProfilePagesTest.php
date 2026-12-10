<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Plan ve modül profil sayfaları: Product/Offer yapısal verisi, 404 kuralları, ürün merkezi özellik bağlantıları ve
| sayfa başına sabit sorgu sayısı.
*/

beforeEach(function () {
    $this->stock = PricingFixtures::module('stock', 'Stock', ['TRY' => ['monthly' => '100.00']]);
    $this->hr = PricingFixtures::module('hr', 'HR', purchasable: false);
    $this->basic = PricingFixtures::plan('basic', 'Basic', ['TRY' => ['monthly' => '1000.50', 'yearly' => '10000.00']], [$this->stock]);
    $this->quote = PricingFixtures::plan('quote', 'Quote', ['TRY' => ['monthly' => '5.00']], purchasable: false);
    PricingFixtures::pricingPage();
    SiteFixtures::page(PageKind::ModulesIndex, ['tr' => 'moduller', 'en' => 'modules', 'de' => 'module', 'fr' => 'modules-fr', 'nl' => 'modules-nl']);
    $this->planProfile = PricingFixtures::profile($this->basic, ['tr' => 'basic-plan', 'en' => 'basic-plan', 'de' => 'basic-plan', 'fr' => 'basic-plan', 'nl' => 'basic-plan'], 'Basic Plan', features: [['title' => 'Feature one', 'text' => 'Feature text']]);
    $this->quoteProfile = PricingFixtures::profile($this->quote, ['tr' => 'quote-plan', 'en' => 'quote-plan', 'de' => 'quote-plan', 'fr' => 'quote-plan', 'nl' => 'quote-plan'], 'Quote Plan');
    $this->moduleProfile = PricingFixtures::profile($this->stock, ['tr' => 'stock-module', 'en' => 'stock-module', 'de' => 'stock-module', 'fr' => 'stock-module', 'nl' => 'stock-module'], 'Stock Module');
});

/**
 * Ürün merkezinin altında özellik sayfası kurar (üst sayfa baştan verilir; yol dizini çocuk yoluyla oluşur).
 *
 * @param  array<string, string>  $slugs  Dil => slug.
 */
function featurePage(Page $hub, array $slugs, bool $published = true): Page
{
    $page = Page::factory()->state(['kind' => PageKind::Feature, 'key' => null, 'parent_id' => $hub->getKey()])->create();

    foreach ($slugs as $locale => $slug) {
        $factory = PageTranslation::factory()->locale($locale);
        ($published ? $factory->published() : $factory)->state(['page_id' => $page->getKey(), 'slug' => $slug, 'title' => ucfirst($slug).' '.$locale])->create();
    }

    return $page->refresh();
}

/** Sayfadaki Product düğümleri. */
function productNodes(string $html): array
{
    preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $matches);
    $nodes = [];

    foreach ($matches[1] as $json) {
        foreach (json_decode($json, true)['@graph'] ?? [] as $node) {
            if (($node['@type'] ?? null) === 'Product') {
                $nodes[] = $node;
            }
        }
    }

    return $nodes;
}

it('renders a plan profile with one H1, features and a buy link', function () {
    $html = $this->get('/fiyatlar/basic-plan/')->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($html)->toContain('Basic Plan tr')->toContain('Feature one')->toContain('plan=basic');
});

it('emits Product and Offer JSON-LD with exact price and currency for a purchasable plan', function () {
    $nodes = productNodes($this->get('/fiyatlar/basic-plan/')->getContent());
    $offers = $nodes[0]['offers'] ?? [];
    $offers = isset($offers['@type']) ? [$offers] : $offers;

    expect($nodes)->toHaveCount(1)
        ->and(collect($offers)->pluck('price')->all())->toContain('1000.50')
        ->and(collect($offers)->pluck('priceCurrency')->unique()->all())->toBe(['TRY']);
});

it('emits no offer for a plan that is not purchasable', function () {
    $nodes = productNodes($this->get('/fiyatlar/quote-plan/')->assertOk()->getContent());

    expect($nodes)->toHaveCount(1)
        ->and($nodes[0])->not->toHaveKey('offers');
});

it('lists the plans that include the module on its profile', function () {
    $html = $this->get('/moduller/stock-module/')->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)->and($html)->toContain('Basic');
});

it('serves profiles in five languages with the matching canonical address', function (string $url) {
    $html = $this->get($url)->assertOk()->getContent();

    expect(SiteFixtures::canonical($html))->toBe(SiteFixtures::url($url));
})->with(['/fiyatlar/basic-plan/', '/en/pricing/basic-plan/', '/de/preise/basic-plan/', '/fr/tarifs/basic-plan/', '/nl/prijzen/basic-plan/']);

it('returns 404 when the translation is unpublished or the plan is inactive', function () {
    CatalogProfileTranslation::query()->where('profile_id', $this->quoteProfile->getKey())->update(['status' => 'draft']);
    $this->basic->update(['is_active' => false]);

    $this->get('/fiyatlar/quote-plan/')->assertNotFound();
    $this->get('/fiyatlar/basic-plan/')->assertNotFound();
});

it('links the product hub to its published feature pages only', function () {
    $hub = SiteFixtures::page(PageKind::ProductErp, ['tr' => 'erp', 'en' => 'erp', 'de' => 'erp', 'fr' => 'erp', 'nl' => 'erp']);
    $feature = featurePage($hub, ['tr' => 'stok', 'en' => 'stock', 'de' => 'lager', 'fr' => 'stock-fr', 'nl' => 'voorraad']);
    $draft = featurePage($hub, ['tr' => 'taslak', 'en' => 'draft', 'de' => 'entwurf', 'fr' => 'brouillon', 'nl' => 'concept'], published: false);

    $html = $this->get('/erp/')->assertOk()->getContent();

    expect(SiteFixtures::h1Count($html))->toBe(1)->and($html)->toContain('/erp/stok/')->not->toContain('taslak');
});

it('keeps the warm query count constant as the catalog grows', function () {
    $this->get('/fiyatlar/')->assertOk();

    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/fiyatlar/')->assertOk();

        return count(DB::getQueryLog());
    };

    $before = $count();

    foreach (range(1, 6) as $i) {
        PricingFixtures::plan("extra-{$i}", "Extra {$i}", ['TRY' => ['monthly' => '9.00']], [$this->stock]);
    }
    $this->get('/fiyatlar/')->assertOk();

    expect($count())->toBe($before);
});
