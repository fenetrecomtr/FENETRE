<?php

use App\Models\Dashboard\SearchDocument;
use App\Services\Search\SearchDocumentSearcher;
use App\Services\Search\SearchEntityType;
use App\Services\Search\SearchTextFolder;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Arama belgesi üretir (dizin eşzamanlamasını atlayarak). Not: InnoDB tam metin dizini yalnız COMMIT sonrası görünür;
 * test işlemi içinde bu yüzden eşleşme başlık ön eki üzerinden doğrulanır.
 *
 * @param  array<string, mixed>  $attributes
 */
function dashSearchDoc(string $title, array $attributes = []): SearchDocument
{
    return SearchDocument::withoutSyncingToSearch(fn () => SearchDocument::factory()->create(['title' => $title, 'search_text' => SearchTextFolder::fold($title)] + $attributes));
}

it('finds documents by title prefix with a Turkish folded query', function () {
    dashSearchDoc('Istanbul Teknoloji');
    dashSearchDoc('Ankara Yazilim');

    $found = app(SearchDocumentSearcher::class)->search(SearchTextFolder::fold('İSTANBUL'), ['customers.view']);

    expect($found->pluck('title')->all())->toBe(['Istanbul Teknoloji']);
});

it('restricts results to the permissions the caller holds', function () {
    dashSearchDoc('Acme Customer', ['required_permission' => 'customers.view']);
    dashSearchDoc('Acme Order', ['entity_type' => SearchEntityType::Order, 'required_permission' => 'payments.view']);

    $searcher = app(SearchDocumentSearcher::class);

    expect($searcher->search('acme', ['customers.view'])->pluck('title')->all())->toBe(['Acme Customer'])
        ->and($searcher->search('acme', ['payments.view', 'customers.view']))->toHaveCount(2)
        ->and($searcher->search('acme', ['licenses.view']))->toBeEmpty();
});

it('never touches the database when the query or the permission set is empty', function () {
    dashSearchDoc('Acme');
    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    $searcher = app(SearchDocumentSearcher::class);

    expect($searcher->search('', ['customers.view']))->toBeEmpty()
        ->and($searcher->search('acme', []))->toBeEmpty()
        ->and($queries)->toBe(0);
});

it('narrows by entity type and by locale while always including neutral documents', function () {
    dashSearchDoc('Pricing Page TR', ['entity_type' => SearchEntityType::Page, 'locale' => 'tr']);
    dashSearchDoc('Pricing Page DE', ['entity_type' => SearchEntityType::Page, 'locale' => 'de']);
    dashSearchDoc('Pricing Customer', ['locale' => SearchDocument::LOCALE_NEUTRAL]);

    $searcher = app(SearchDocumentSearcher::class);

    expect($searcher->search('pricing', ['customers.view'], locales: ['tr'])->pluck('title')->sort()->values()->all())->toBe(['Pricing Customer', 'Pricing Page TR'])
        ->and($searcher->search('pricing', ['customers.view'], SearchEntityType::Page, ['de'])->pluck('title')->all())->toBe(['Pricing Page DE']);
});

it('ranks heavier (exact-match) documents first', function () {
    dashSearchDoc('Beta Light', ['weight' => 50]);
    dashSearchDoc('Beta Heavy', ['weight' => 300]);

    expect(app(SearchDocumentSearcher::class)->search('beta', ['customers.view'])->pluck('title')->all())->toBe(['Beta Heavy', 'Beta Light']);
});

it('falls back to the database engine once when meilisearch is unreachable and reports it', function () {
    dashSearchDoc('Fallback Corp');
    config(['scout.driver' => 'meilisearch', 'scout.meilisearch.host' => 'http://127.0.0.1:1']);
    $reported = 0;
    $this->app->make(ExceptionHandler::class)->reportable(function (Throwable $e) use (&$reported) {
        $reported++;

        return false;
    });

    $searcher = app(SearchDocumentSearcher::class);
    $found = $searcher->search('fallback', ['customers.view']);

    expect($found->pluck('title')->all())->toBe(['Fallback Corp'])
        ->and($searcher->usedFallback())->toBeTrue()
        ->and($reported)->toBe(1);
});

it('does not hide failures of the database engine itself', function () {
    dashSearchDoc('Broken');
    Schema::rename('search_documents', 'search_documents_gone');

    try {
        expect(fn () => app(SearchDocumentSearcher::class)->search('broken', ['customers.view']))->toThrow(QueryException::class);
    } finally {
        Schema::rename('search_documents_gone', 'search_documents');
    }
});

it('indexes only text columns for the database engine and adds filter fields for external engines', function () {
    $document = dashSearchDoc('Payload Check', ['keywords' => 'hidden@example.test']);

    config(['scout.driver' => 'database']);
    expect(array_keys($document->toSearchableArray()))->toBe(['title', 'search_text']);

    config(['scout.driver' => 'meilisearch']);
    expect(array_keys($document->toSearchableArray()))->toBe(['title', 'search_text', 'required_permission', 'entity_type', 'locale', 'weight', 'source_updated_at'])
        ->and($document->toSearchableArray()['entity_type'])->toBe('customer');
});

it('uses a single prefixed index name and keeps one row per entity and locale', function () {
    $document = dashSearchDoc('Unique Row', ['entity_public_id' => str_repeat('C', 26)]);

    expect($document->searchableAs())->toBe('panel_search')
        ->and(fn () => dashSearchDoc('Duplicate', ['entity_public_id' => str_repeat('C', 26)]))->toThrow(QueryException::class);
});

it('configures meilisearch on the project port with filterable permission fields', function () {
    expect(config('scout.meilisearch.host'))->toContain(':7713')
        ->and(config('scout.meilisearch.index-settings.panel_search.filterableAttributes'))->toContain('required_permission', 'entity_type', 'locale')
        ->and(config('scout.driver'))->toBe('database');
});
