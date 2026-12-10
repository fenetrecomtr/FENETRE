<?php

use App\Livewire\Search\CommandPalette;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Customer;
use App\Models\User;
use App\Services\Search\Panel\EntityUrlResolver;
use App\Services\Search\Panel\MatchHighlighter;
use App\Services\Search\Panel\PanelSearch;
use App\Services\Search\Panel\SearchQuery;
use App\Services\Search\SearchEntityType;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('strips LIKE wildcards so a wildcard-only query cannot match every permitted document', function (string $raw) {
    Customer::create(['type' => 'organization', 'name' => 'Joker Firma', 'locale' => 'tr']);
    $user = User::factory()->owner()->create();

    $query = SearchQuery::parse($raw);
    $results = app(PanelSearch::class)->search($user, $query, 10);

    expect($query->isSearchable())->toBeFalse()
        ->and($results->groups)->toBe([]);
})->with(['%%', '__', '\\\\', '%_%', '  %  ']);

it('removes wildcard characters from a longer term but keeps the searchable text', function () {
    expect(SearchQuery::parse('jo%ker')->folded)->toBe('jo ker')
        ->and(SearchQuery::parse('50%')->folded)->toBe('50');
});

it('shows pages and posts only to roles that can edit them, because they open the edit page', function () {
    $page = Page::factory()->create();
    PageTranslation::factory()->create(['page_id' => $page->id, 'title' => 'Duzenlenebilir Sayfa', 'slug' => 'duzenlenebilir']);

    $viewer = User::factory()->create();
    $editor = User::factory()->owner()->create();

    expect($viewer->can('view', $page))->toBeTrue()
        ->and($viewer->can('update', $page))->toBeFalse()
        ->and(app(PanelSearch::class)->visibleUrls($viewer, SearchEntityType::Page, [$page->public_id]))->toBe([])
        ->and(app(PanelSearch::class)->visibleUrls($editor, SearchEntityType::Page, [$page->public_id]))->toHaveKey($page->public_id);
});

it('knows which entity types open an edit page', function () {
    $resolver = app(EntityUrlResolver::class);

    expect($resolver->opensEditPage(SearchEntityType::Page))->toBeTrue()
        ->and($resolver->opensEditPage(SearchEntityType::Post))->toBeTrue()
        ->and($resolver->opensEditPage(SearchEntityType::Customer))->toBeFalse()
        ->and($resolver->opensEditPage(SearchEntityType::Installation))->toBeFalse();
});

it('gives every entity type its own icon from the single Heroicons set', function () {
    $icons = collect(SearchEntityType::cases())->map(fn (SearchEntityType $type) => $type->icon()->name)->all();

    // Sayfa ve fatura aynı belge simgesini paylaşabilir; diğer türler ayrışır.
    expect(count(array_unique($icons)))->toBeGreaterThanOrEqual(count($icons) - 1);
});

it('does not compute any section until the palette has been opened', function () {
    $this->actingAs(User::factory()->owner()->create());
    Customer::create(['type' => 'organization', 'name' => 'Tembel Firma', 'locale' => 'tr']);

    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    $component = Livewire::test(CommandPalette::class)->set('query', 'Tembel');
    $closedQueries = $queries;

    $component->assertDontSee('Tembel Firma');
    expect($component->get('activated'))->toBeFalse();

    $component->call('activate')->assertSeeHtml('<mark>Tembel</mark> Firma');
    expect($queries)->toBeGreaterThan($closedQueries);
});

it('does not re-render for actions that only change server state', function () {
    $this->actingAs(User::factory()->owner()->create());
    $customer = Customer::create(['type' => 'organization', 'name' => 'Eylem Firma', 'locale' => 'tr']);

    $component = Livewire::test(CommandPalette::class)->call('activate')
        ->call('remember', SearchEntityType::Customer->value, $customer->public_id)
        ->assertOk();

    // Yalnız sunucu durumunu değiştiren eylem yeniden çizimi atlar (skipRender).
    expect($component->instance()->shouldSkipRender())->toBeTruthy();
});

describe('match highlighting', function () {
    it('wraps matches in mark tags using the same Turkish-aware folding as the index', function () {
        expect((string) MatchHighlighter::highlight('Işık Firma', 'isik'))->toBe('<mark>Işık</mark> Firma')
            ->and((string) MatchHighlighter::highlight('İstanbul Şube', 'istanbul sube'))->toBe('<mark>İstanbul</mark> <mark>Şube</mark>');
    });

    it('escapes user text before and after the highlighted part', function () {
        expect((string) MatchHighlighter::highlight('<b>x</b> & Acme', 'acme'))->toBe('&lt;b&gt;x&lt;/b&gt; &amp; <mark>Acme</mark>');
    });

    it('returns escaped text when nothing matches or the query is empty', function () {
        expect((string) MatchHighlighter::highlight('<i>Firma</i>', 'zzz'))->toBe('&lt;i&gt;Firma&lt;/i&gt;')
            ->and((string) MatchHighlighter::highlight('Firma', ''))->toBe('Firma');
    });

    it('caps the number of highlighted words', function () {
        $html = (string) MatchHighlighter::highlight('a b c d e f g', 'a b c d e f g');

        expect(substr_count($html, '<mark>'))->toBe(5)
            ->and($html)->toContain('<mark>a</mark>')->toContain('<mark>e</mark>')
            ->not->toContain('<mark>f</mark>')->not->toContain('<mark>g</mark>');
    });
});
