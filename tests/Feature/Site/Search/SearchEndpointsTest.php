<?php

use App\Models\Cms\SiteSearchQuery;
use App\Site\Search\SearchQueryLog;
use App\Site\Search\SiteSearch;
use App\Site\Settings\SiteSettings;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Site\Search\SearchFixtures;

/*
| Arama uçları: öneri JSON'u, sayfalama, sorgu günlüğü, eş anlamlılar ve hız sınırı.
| Sonuç sayfasının HTML'i `SearchPageTest` içindedir.
*/

beforeEach(function () {
    SearchFixtures::searchPage();
});

it('returns at most six suggestions as JSON with escaped highlighted titles', function () {
    foreach (range(1, 8) as $i) {
        SearchFixtures::page('en', "guide-{$i}", "Guide {$i} <b>for</b> invoices", 'Invoice handling.');
    }
    SearchFixtures::index();

    $response = $this->getJson('/en/search/suggest/?q=invoice')->assertOk();

    expect($response->json('hits'))->toHaveCount(6)
        ->and($response->json('hits.0.url'))->toStartWith('/en/guide-')->toEndWith('/')
        ->and($response->json('hits.0.title_html'))->not->toContain('<b>')
        ->and($response->json('hits.0.type_label'))->toBe('Pages')
        ->and($response->json('status'))->toBe('6 results')
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=60')
        ->and($response->headers->get('Cache-Control'))->toContain('public')
        ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex');

    $this->getJson('/en/search/suggest/?q=i')->assertOk()->assertJsonPath('hits', []);
});

it('answers a repeated suggestion with 304 through its ETag', function () {
    SearchFixtures::page('en', 'plans', 'Plans', 'Choose a plan.');
    SearchFixtures::index();

    $first = $this->getJson('/en/search/suggest/?q=plans')->assertOk();
    $etag = $first->headers->get('ETag');

    expect($etag)->not->toBeNull();

    $this->getJson('/en/search/suggest/?q=plans', ['If-None-Match' => $etag])->assertStatus(304);
    $this->getJson('/en/search/suggest/?q=other', ['If-None-Match' => $etag])->assertOk();
});

it('sanitizes the suggestion query and ignores array input', function () {
    SearchFixtures::index();

    $this->getJson('/en/search/suggest/?q='.urlencode('<script>alert(1)</script>plans'))
        ->assertOk()
        ->assertJsonPath('query', 'alert(1)plans');

    $this->getJson('/en/search/suggest/?q[]=plans')->assertOk()->assertJsonPath('query', '');
});

it('paginates one result type and reports the totals of every type', function () {
    foreach (range(1, 12) as $i) {
        SearchFixtures::page('en', "faq-page-{$i}", "Handbook chapter {$i}", 'Handbook text.');
    }
    SearchFixtures::index();

    $all = app(SiteSearch::class)->search('handbook', 'en');
    $second = app(SiteSearch::class)->search('handbook', 'en', 'page', 2);

    expect($all->totals['page'])->toBe(12)
        ->and($all->groups['page'])->toHaveCount(5)
        ->and($second->groups['page'])->toHaveCount(2)
        ->and($second->page)->toBe(2)
        ->and($second->lastPage)->toBe(2);
});

it('logs only masked, normalized queries and counts zero-result searches', function () {
    SearchFixtures::page('en', 'plans', 'Plans', 'Choose a plan.');
    SearchFixtures::index();

    $search = app(SiteSearch::class);
    $search->search('PLANS', 'en');
    $search->search('plans', 'en');
    $search->search('missing thing', 'en');
    $search->search('jane.doe@example.org', 'en');
    $search->search('call 5551234567', 'en');
    $search->search('plans', 'en', null, 2);

    $logged = SiteSearchQuery::query()->orderBy('query_normalized')->get(['query_normalized', 'searches', 'zero_results']);

    expect($logged->pluck('query_normalized')->all())->toBe(['call', 'missing thing', 'plans'])
        ->and($logged->firstWhere('query_normalized', 'plans')->searches)->toBe(2)
        ->and($logged->firstWhere('query_normalized', 'plans')->zero_results)->toBe(0)
        ->and($logged->firstWhere('query_normalized', 'missing thing')->zero_results)->toBe(1);

    // Öneri uç noktası günlüğe yazmaz.
    $this->getJson('/en/search/suggest/?q=plans');
    expect(SiteSearchQuery::query()->where('query_normalized', 'plans')->value('searches'))->toBe(2);
});

it('expands queries with synonyms configured in the site settings', function () {
    $settings = app(SiteSettings::class);
    $settings->search_synonyms = ['en' => [['pricing', 'cost']]];
    $settings->save();
    SearchFixtures::page('en', 'cost-page', 'What it costs', 'See the cost overview.');
    SearchFixtures::page('en', 'pricing-page', 'Pricing', 'Our pricing.');
    SearchFixtures::index();

    $urls = collect(app(SiteSearch::class)->search('pricing', 'en')->groups['page'])->map(fn ($hit) => $hit->urlPath);

    expect($urls->all())->toContain('/en/pricing-page/')->toContain('/en/cost-page/');
});

it('throttles runaway search traffic', function () {
    foreach (range(1, 60) as $ignored) {
        $this->get('/en/search/?q=x1')->assertOk();
    }

    // Dil hız sınırından önce çözülür: 429 sayfası URL'deki dilde çıkar.
    $this->get('/en/search/?q=x1')->assertStatus(429)->assertSee('lang="en"', false);
});

it('caps the query log and prunes rows older than the retention period', function () {
    config(['site.search.query_log.max_rows' => 1, 'site.search.query_log.retention_days' => 30]);
    $log = app(SearchQueryLog::class);

    $log->record('en', 'first query', 1);
    Cache::forget('site:search:query-log-full');
    $log->record('en', 'second query', 1);
    // Var olan sorgu sayılmaya devam eder; yeni sorgu sınırda kaydedilmez.
    $log->record('en', 'first query', 1);

    expect(SiteSearchQuery::query()->pluck('searches', 'query_normalized')->all())->toBe(['first query' => 2]);

    SiteSearchQuery::query()->update(['last_searched_at' => now()->subDays(31)]);
    (new SiteSearchQuery)->pruneAll();

    expect(SiteSearchQuery::query()->count())->toBe(0);
});
