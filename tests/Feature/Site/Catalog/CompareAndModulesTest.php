<?php

use App\Enums\Cms\FeatureValueKind;
use App\Enums\Cms\PageKind;
use App\Models\Cms\FeatureGroup;
use App\Models\Cms\FeatureRow;
use App\Models\Cms\PageTranslation;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Karşılaştırma matrisi (evet/hayır/metin/modülden türeyen hücreler) ve modül dizini: dizin sırası, fiyat/teklif ayrımı,
| 404 ve 5 dil.
*/

beforeEach(function () {
    $this->stock = PricingFixtures::module('stock', 'Stock', ['TRY' => ['monthly' => '100.00']]);
    $this->hr = PricingFixtures::module('hr', 'HR', purchasable: false);
    $this->basic = PricingFixtures::plan('basic', 'Basic', ['TRY' => ['monthly' => '1000.00']], [$this->stock], sort: 1);
    $this->pro = PricingFixtures::plan('pro', 'Pro', ['TRY' => ['monthly' => '2000.00']], [$this->stock, $this->hr], sort: 2);
    $this->compare = SiteFixtures::page(PageKind::Compare, ['tr' => 'karsilastirma', 'en' => 'compare', 'de' => 'vergleich', 'fr' => 'comparer', 'nl' => 'vergelijken']);
    $this->modulesIndex = SiteFixtures::page(PageKind::ModulesIndex, ['tr' => 'moduller', 'en' => 'modules', 'de' => 'module', 'fr' => 'modules-fr', 'nl' => 'modules-nl']);
});

function featureRow(string $label, ?object $module = null): FeatureRow
{
    $group = FeatureGroup::factory()->create(['name' => PricingFixtures::all('Group')]);

    return FeatureRow::factory()->create(['group_id' => $group->getKey(), 'label' => PricingFixtures::all($label), 'module_id' => $module?->getKey()]);
}

it('renders yes, no and text cells and derives module rows from the plan modules', function () {
    $yes = featureRow('Row yes');
    $yes->plans()->attach([$this->basic->getKey() => ['value_kind' => FeatureValueKind::Yes->value], $this->pro->getKey() => ['value_kind' => FeatureValueKind::No->value]]);
    $text = featureRow('Row text');
    $text->plans()->attach([$this->basic->getKey() => ['value_kind' => FeatureValueKind::Text->value, 'value_text' => PricingFixtures::all('5 users')]]);
    featureRow('Row HR', $this->hr);

    $html = $this->get('/karsilastirma/')->assertOk()->getContent();
    $plain = strip_tags($html);

    expect(SiteFixtures::h1Count($html))->toBe(1)
        ->and($plain)->toContain('Row yes')->toContain('5 users')->toContain('Row HR')
        ->and($plain)->toContain('Basic')->toContain('Pro');
});

it('does not render a matrix when no feature row exists', function () {
    $html = $this->get('/karsilastirma/')->assertOk()->getContent();

    expect($html)->not->toContain('<th scope="row"')
        ->and(strip_tags($html))->not->toContain((string) trans('site_catalog.plan.core_label', [], 'tr'));
});

it('lists every active module with price or contact status', function () {
    $html = $this->get('/moduller/')->assertOk()->getContent();
    $plain = html_entity_decode(strip_tags($html));

    expect($plain)->toContain('Stock')->toContain('HR')->toContain('100,00')
        ->and($plain)->toContain(__('site_catalog.module.contact_only', [], 'tr'));
});

it('hides inactive modules from the directory', function () {
    PricingFixtures::module('hidden', 'Hidden Module', active: false);

    $this->get('/moduller/')->assertOk()->assertDontSee('Hidden Module');
});

it('serves both pages in all five languages', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/en/compare/', '/de/vergleich/', '/fr/comparer/', '/nl/vergelijken/', '/en/modules/', '/de/module/', '/fr/modules-fr/', '/nl/modules-nl/']);

it('returns 404 for an unpublished compare page', function () {
    PageTranslation::query()->where('page_id', $this->compare->getKey())->update(['status' => 'draft']);

    $this->get('/karsilastirma/')->assertNotFound();
});

it('lists the licence core first, included in every plan, in all five languages', function (string $locale, string $path) {
    featureRow('Row HR', $this->hr);

    $plain = (string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($this->get($path)->assertOk()->getContent()), ENT_QUOTES));
    $core = array_values((array) trans('site_catalog.plan.core', [], $locale));
    $title = (string) trans('site_catalog.plan.core_label', [], $locale);

    expect($plain)->toContain($title)
        ->and(strpos($plain, $title))->toBeLessThan(strpos($plain, 'Row HR'));

    foreach ($core as $label) {
        expect($plain)->toContain($label.' '.__('ds_sections_b.pricing_included', [], $locale).' '.__('ds_sections_b.pricing_included', [], $locale));
    }
})->with([
    ['tr', '/karsilastirma/'], ['en', '/en/compare/'], ['de', '/de/vergleich/'], ['fr', '/fr/comparer/'], ['nl', '/nl/vergelijken/'],
]);

it('writes add-on for a purchasable module outside the plan and keeps the dash for a quote-only module', function () {
    $extra = PricingFixtures::module('extra', 'Extra');
    featureRow('Row extra', $extra);
    featureRow('Row HR', $this->hr);

    $html = $this->get('/karsilastirma/')->assertOk()->getContent();
    $row = function (string $label) use ($html): string {
        preg_match('#<th scope="row"[^>]*>\s*'.$label.'.*?</tr>#s', $html, $match);

        return (string) preg_replace('/\s+/u', ' ', strip_tags($match[0] ?? ''));
    };
    $addon = (string) __('site_catalog.module.addon', [], 'tr');
    $dash = (string) __('ds_sections_b.pricing_not_included', [], 'tr');

    expect(substr_count($row('Row extra'), $addon))->toBe(2)
        ->and($row('Row HR'))->toContain($dash)->not->toContain($addon);
});

it('does not repeat a core line the editor already wrote as a row', function () {
    $written = (string) trans('site_catalog.plan.core.sales', [], 'tr');
    featureRow($written, $this->stock);

    $html = $this->get('/karsilastirma/')->assertOk()->getContent();

    expect(preg_match_all('#<th scope="row"[^>]*>\s*'.preg_quote($written, '#').'#', $html))->toBe(1);
});
