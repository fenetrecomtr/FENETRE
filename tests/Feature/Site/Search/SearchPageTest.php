<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\SiteSearchQuery;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Site\Search\SearchFixtures;
use Tests\Feature\Site\SiteFixtures;

/*
| Arama sonuç sayfası (`SearchHandler`): JS'siz GET formu, gruplu sonuçlar, süzgeç, sayfalama, boş durumlar,
| `noindex` ve önbellek davranışı, kaçışlama.
*/

beforeEach(function () {
    $this->searchPage = SearchFixtures::searchPage();
});

it('renders a JS-free GET form with the panel title as the only H1 for an empty query', function () {
    $html = $this->get('/en/search/')->assertOk()->getContent();

    expect($html)->toContain('role="search"')
        ->toContain('method="get"')
        ->toContain('action="/en/search/"')
        ->toContain('name="q"')
        ->toContain('Search en')
        ->and(SiteFixtures::h1Count($html))->toBe(1)
        ->and(SiteFixtures::canonical($html))->toBe(SiteFixtures::url('/en/search/'));
});

it('serves the main-language search page without a locale prefix', function () {
    $html = $this->get('/search/')->assertOk()->getContent();

    expect($html)->toContain('action="/search/"')
        ->and(SiteFixtures::canonical($html))->toBe(SiteFixtures::url('/search/'));

    $this->get('/tr/search/')->assertNotFound();
});

it('shows highlighted, escaped results grouped by type with canonical addresses', function () {
    SearchFixtures::page('en', 'invoices', 'Invoices <i>Guide</i>', 'How to send an invoice to a customer and track the invoice payment.');
    SearchFixtures::index();

    $response = $this->get('/en/search/?q=invoice')->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('<mark>Invoices</mark>')
        ->toContain('href="/en/invoices/"')
        ->toContain('Pages')
        ->not->toContain('<i>Guide</i>')
        ->toContain('&lt;i&gt;');
});

it('marks query pages noindex,follow, keeps the canonical on the bare search page and bypasses caching', function () {
    SearchFixtures::page('en', 'invoices', 'Invoices', 'Invoice handling.');
    SearchFixtures::index();

    $response = $this->get('/en/search/?q=invoice')->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('noindex,follow')
        ->and(SiteFixtures::canonical($html))->toBe(SiteFixtures::url('/en/search/'))
        ->and($html)->not->toContain('application/ld+json')
        ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex, follow')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('lets the panel SEO row decide indexing of the bare search page', function () {
    $this->searchPage->seo()->create(['locale' => 'en', 'title' => 'Panel Search Title', 'robots_index' => true, 'robots_follow' => true]);

    $html = $this->get('/en/search/')->assertOk()->getContent();

    expect($html)->toContain('<title>Panel Search Title</title>')->not->toContain('noindex');

    $this->searchPage->seo()->where('locale', 'en')->update(['robots_index' => false]);

    expect($this->get('/en/search/')->getContent())->toContain('noindex');
});

it('never page-caches the search endpoint, with or without a query (it is a field endpoint, not a content page)', function () {
    config(['site.page_cache.enabled' => true, 'site.page_cache.store' => 'array']);
    Cache::store('array')->flush();
    SearchFixtures::page('en', 'invoices', 'Invoices', 'Invoice handling.');
    SearchFixtures::index();

    foreach (['/en/search/', '/en/search/', '/en/search/?q=invoice', '/en/search/?q=invoice'] as $url) {
        $this->get($url)->assertOk()->assertHeaderMissing('X-Page-Cache');
    }
});

it('filters by result type, reports counts per type and paginates the selected type', function () {
    foreach (range(1, 12) as $i) {
        SearchFixtures::page('en', "handbook-{$i}", "Handbook chapter {$i}", 'Handbook text.');
    }
    $group = FaqGroup::factory()->create(['key' => 'handbook', 'name' => ['en' => 'Handbook']]);
    SiteFixtures::everywhere(PageKind::Faq, 'faq');
    $group->items()->create(['question' => ['en' => 'Where is the handbook?'], 'answer' => ['en' => '<p>Online.</p>'], 'is_active' => true]);
    SearchFixtures::index();

    $overview = $this->get('/en/search/?q=handbook')->assertOk()->getContent();

    expect($overview)->toContain('href="/en/search/?q=handbook&amp;type=page"')
        ->toContain('Show All (12)')
        ->toContain('Frequently Asked Questions')
        ->not->toContain('Handbook chapter 6');

    $second = $this->get('/en/search/?q=handbook&type=page&page=2')->assertOk()->getContent();

    expect($second)->toContain('<mark>Handbook</mark> chapter')
        ->toContain('aria-current="page"')
        ->toContain('rel="prev"')
        ->not->toContain('Where is the handbook?');
});

it('ignores an unknown type and clamps an out-of-range page', function () {
    SearchFixtures::page('en', 'invoices', 'Invoices', 'Invoice handling.');
    SearchFixtures::index();

    $this->get('/en/search/?q=invoice&type=nonsense&page=99')->assertOk()->assertSee('Invoices');
    $this->get('/en/search/?q=invoice&type=page&page=99')->assertOk()->assertSee('Invoices');
    $this->get('/en/search/?q[]=invoice&type[]=page')->assertOk();
});

it('shows the empty state with panel menu links when nothing matches', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    SearchFixtures::index();

    $html = $this->get('/en/search/?q=zzzunknownzzz')->assertOk()->getContent();

    expect($html)->toContain('No Results Found')
        ->toContain('ui-empty')
        ->toContain('href="/en/contact/"')
        ->toContain('zzzunknownzzz');
});

it('explains too short queries without searching or logging', function () {
    $html = $this->get('/en/search/?q=a')->assertOk()->getContent();

    expect($html)->toContain('Search Is Too Short')->toContain('at least 2 characters')
        ->and(SiteSearchQuery::query()->count())->toBe(0);
});

it('renders every label in each of the five languages', function (string $locale, string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)->toContain(__('site_search.idle.title', [], $locale))
        ->toContain(__('site_search.form.submit', [], $locale))
        ->toContain('<html lang="'.$locale.'"');
})->with([
    'tr' => ['tr', '/search/'],
    'en' => ['en', '/en/search/'],
    'de' => ['de', '/de/search/'],
    'fr' => ['fr', '/fr/search/'],
    'nl' => ['nl', '/nl/search/'],
]);

it('neutralizes markup in the query and in indexed content', function () {
    SearchFixtures::page('en', 'xss', 'Plain Title', '<script>alert(1)</script> invoice details');
    SearchFixtures::index();

    $html = $this->get('/en/search/?q='.urlencode('"><script>alert(2)</script>invoice'))->assertOk()->getContent();

    expect($html)->not->toContain('<script>alert')
        ->and($html)->not->toContain('"><script');
});

it('returns 404 when the search page is not published in the language', function () {
    $this->searchPage->translations()->where('locale', 'de')->update(['status' => 'draft']);

    $this->get('/de/search/?q=test')->assertNotFound();
});

it('embeds the command palette once with a server-fed suggest endpoint and no static items', function () {
    $html = $this->get('/en/search/')->assertOk()->getContent();

    expect(substr_count($html, 'id="command-palette"'))->toBe(1)
        ->and($html)->toContain('data-suggest-url="/en/search/suggest/"')
        ->toContain('site-search')
        ->and($html)->not->toContain('ui-command-item');
});

it('shows a localized page trail instead of raw paths in result rows', function () {
    $parent = SearchFixtures::page('en', 'services', 'Our Services');
    $child = SearchFixtures::page('en', 'consulting', 'Consulting', 'Quarterly stocktaking advice.');
    $child->update(['parent_id' => $parent->getKey()]);
    $child->translationFor('en')->update(['slug' => 'stocktaking']);
    SearchFixtures::page('en', 'loner', 'Loner', 'Stocktaking alone.');
    SearchFixtures::index();

    $html = $this->get('/en/search/?q=stocktaking')->assertOk()->getContent();
    preg_match_all('#<li class="ui-stack site-search-result".*?</li>#s', $html, $rows);
    $text = implode("\n", array_map(fn (string $row): string => strip_tags($row), $rows[0]));
    preg_match_all('#class="[^"]*site-search-trail[^"]*"[^>]*>\s*([^<]*?)\s*<#', $html, $trails);

    expect($rows[0])->toHaveCount(2)
        ->and($text)->not->toContain('/en/')->not->toContain('services/')
        ->and($trails[1])->toBe(['Our Services']);
});
