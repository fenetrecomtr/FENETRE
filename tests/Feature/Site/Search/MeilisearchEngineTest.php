<?php

use App\Models\Cms\SiteSearchDocument;
use App\Site\Search\Data\SearchDocumentData;
use App\Site\Search\Engines\DatabaseSearchEngine;
use App\Site\Search\Engines\MeilisearchEngine;
use App\Site\Search\Engines\SearchEngine;
use App\Site\Search\SearchIndexer;
use App\Site\Search\SearchSettingsApplier;
use App\Site\Settings\SiteSettings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Site\Search\SearchFixtures;

beforeEach(function () {
    config([
        'scout.meilisearch.host' => 'http://meili.test:7713',
        'scout.meilisearch.key' => 'test-master-key',
        'scout.prefix' => 'qa_',
    ]);
    $this->document = new SearchDocumentData('tr', 'post', 'cms_post', 7, 'Başlık', '/blog/baslik/', 'Özet', 'Gövde metni', 'Alt başlık', 'etiket', now());
});

it('selects the engine from the scout driver', function () {
    config(['scout.driver' => 'database']);
    app()->forgetInstance(SearchEngine::class);
    expect(app(SearchEngine::class))->toBeInstanceOf(DatabaseSearchEngine::class);

    config(['scout.driver' => 'meilisearch']);
    app()->forgetInstance(SearchEngine::class);
    expect(app(SearchEngine::class))->toBeInstanceOf(MeilisearchEngine::class);
});

it('writes and removes documents through the REST API with the master key', function () {
    Http::fake(['meili.test:7713/*' => Http::response(['taskUid' => 1], 202)]);
    $engine = app(MeilisearchEngine::class);

    $engine->index($this->document);
    $engine->remove($this->document->key());

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'http://meili.test:7713/indexes/qa_site_documents/documents?primaryKey=id'
        && $request->hasHeader('Authorization', 'Bearer test-master-key')
        && $request->data()[0]['id'] === 'tr-post-cms_post-7'
        && $request->data()[0]['doc_type'] === 'post');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
        && $request->url() === 'http://meili.test:7713/indexes/qa_site_documents/documents/tr-post-cms_post-7');
});

it('searches with language and type filters and maps hits', function () {
    Http::fake(['meili.test:7713/*' => Http::response(['hits' => [
        ['doc_type' => 'post', 'title' => 'Başlık', 'url_path' => '/blog/baslik/', 'excerpt' => 'Özet', 'body' => 'Gövde', '_rankingScore' => 0.9],
    ]])]);

    $hits = app(MeilisearchEngine::class)->search('tr', [['fiyat', 'ucret'], ['paket']], 'post', 10);

    expect($hits)->toHaveCount(1)
        ->and($hits[0]->urlPath)->toBe('/blog/baslik/')
        ->and($hits[0]->score)->toBe(0.9);

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/indexes/qa_site_documents/search')
        && $request['q'] === 'fiyat paket'
        && $request['filter'] === ['locale = "tr"', 'doc_type = "post"']
        && $request['limit'] === 10);
});

it('rebuilds the index with settings, synonyms and stop words from the site settings', function () {
    Http::fake(['meili.test:7713/*' => Http::response(['taskUid' => 1], 202)]);
    $settings = app(SiteSettings::class);
    $settings->search_synonyms = ['tr' => [['Fiyat', 'Ücret']]];
    $settings->search_stopwords = ['tr' => ['ve', 'İle']];
    $settings->save();

    app(MeilisearchEngine::class)->rebuild([$this->document]);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && str_ends_with($request->url(), '/qa_site_documents_tmp/settings')
        && $request['searchableAttributes'] === ['title', 'headings', 'tags', 'excerpt', 'body']
        && $request['filterableAttributes'] === ['locale', 'doc_type']
        && $request['synonyms'] === ['fiyat' => ['ucret'], 'ucret' => ['fiyat']]
        && $request['stopWords'] === ['ve', 'ile']);
    // Önce geçici dizin kurulur, sonra canlı dizinle takas edilir ve geçici dizin silinir: canlı arama hiçbir an boş kalmaz.
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && str_ends_with($request->url(), '/swap-indexes')
        && $request->data()[0]['indexes'] === ['qa_site_documents', 'qa_site_documents_tmp']);
    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'DELETE' && str_ends_with($request->url(), '/qa_site_documents'));
    Http::assertSentCount(6);

    expect(app(SearchSettingsApplier::class)->payload()['typoTolerance'])->toBe(['enabled' => true]);
});

it('does not break publishing when the search server is down', function () {
    config(['scout.driver' => 'meilisearch']);
    app()->forgetInstance(SearchEngine::class);
    Http::fake(['meili.test:7713/*' => Http::response('down', 503)]);
    $page = SearchFixtures::page('en', 'resilient', 'Resilient Page', 'Still indexed locally.');

    app(SearchIndexer::class)->sync($page, 'en');

    expect(SiteSearchDocument::query()->where('title', 'Resilient Page')->exists())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/indexes/qa_site_documents/documents'));
});
