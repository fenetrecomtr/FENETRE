<?php

use App\Livewire\Search\CommandPalette;
use App\Models\Customer;
use App\Models\Dashboard\SearchDocument;
use App\Models\Dashboard\SearchRecentItem;
use App\Models\License;
use App\Models\User;
use App\Services\Search\Panel\Commands\PaletteCommandRegistry;
use App\Services\Search\Panel\PaletteCatalog;
use App\Services\Search\Panel\PanelSearch;
use App\Services\Search\Panel\SearchQuery;
use App\Services\Search\SearchEntityType;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** Müşteri oluşturur; dizin belgesi model olaylarıyla kendiliğinden yazılır. */
function paletteCustomer(string $name): Customer
{
    return Customer::create(['type' => 'organization', 'name' => $name, 'locale' => 'tr']);
}

/** @return list<string> Sorgunun görünür sonuç başlıkları. */
function paletteTitles(User $user, string $raw): array
{
    $results = app(PanelSearch::class)->search($user, SearchQuery::parse($raw), 10);

    return collect($results->groups)->flatten()->map(fn ($hit) => $hit->title)->values()->all();
}

afterEach(fn () => PaletteCommandRegistry::flush());

it('indexes a customer on save and removes it on delete', function () {
    $customer = paletteCustomer('Indeksli Firma');

    expect(SearchDocument::where('entity_public_id', $customer->public_id)->exists())->toBeTrue();

    $customer->delete();

    expect(SearchDocument::where('entity_public_id', $customer->public_id)->exists())->toBeFalse();
});

it('finds a record for a permitted role', function () {
    paletteCustomer('Gorunur Firma');

    expect(paletteTitles(User::factory()->support()->create(), 'Gorunur'))->toBe(['Gorunur Firma']);
});

it('never leaks a record type the role may not view', function () {
    $customer = paletteCustomer('Sizinti Firma');
    $license = License::factory()->create(['customer_id' => $customer->id]);

    // Editör müşterileri görür, lisansları göremez; dizin belgesi olsa bile sonuçta çıkmaz.
    $editor = User::factory()->editor()->create();
    $titles = paletteTitles($editor, 'Sizinti');

    expect($titles)->toBe(['Sizinti Firma'])
        ->and(SearchDocument::where('entity_public_id', $license->public_id)->exists())->toBeTrue();
});

it('drops a hit whose source record no longer passes the view policy', function () {
    $customer = paletteCustomer('Silinen Firma');
    $support = User::factory()->support()->create();

    // Kaynak kayıt dizinden habersiz (olaysız) silinir: ikinci kapı sonucu yine de eler.
    DB::table('customers')->where('id', $customer->id)->delete();

    expect(paletteTitles($support, 'Silinen'))->toBe([]);
});

it('returns nothing to inactive users and to users without view permissions', function () {
    paletteCustomer('Kapali Firma');

    expect(paletteTitles(User::factory()->owner()->inactive()->create(), 'Kapali'))->toBe([]);
});

it('parses prefix operators and the minimum length', function () {
    expect(SearchQuery::parse('>yeni')->operator)->toBe('>')
        ->and(SearchQuery::parse('@acme')->term)->toBe('acme')
        ->and(SearchQuery::parse('a')->isSearchable())->toBeFalse()
        ->and(SearchQuery::parse(str_repeat('x', 500))->term)->toHaveLength(SearchQuery::MAX_LENGTH);
});

it('does not hit the database for a too-short palette query', function () {
    $this->actingAs(User::factory()->owner()->create());
    $component = Livewire::test(CommandPalette::class)->call('activate');

    $queries = 0;
    DB::listen(function (object $query) use (&$queries) {
        if (str_contains($query->sql, 'search_documents')) {
            $queries++;
        }
    });

    $component->set('query', 'a');

    expect($queries)->toBe(0);
});

it('scopes the palette to customers with the @ operator', function () {
    $this->actingAs(User::factory()->owner()->create());
    paletteCustomer('Operator Firma');

    Livewire::test(CommandPalette::class)->call('activate')
        ->set('query', '@Operator')
        ->assertSeeHtml('<mark>Operator</mark> Firma');
});

it('offers create actions only to roles that may create', function () {
    $this->actingAs(User::factory()->viewer()->create());
    Livewire::test(CommandPalette::class)->call('activate')->set('query', '>')->assertDontSee(__('search_panel.actions.new_customer'));

    $this->actingAs(User::factory()->owner()->create());
    Livewire::test(CommandPalette::class)->call('activate')->set('query', '>')->assertSee(__('search_panel.actions.new_customer'));
});

it('lists navigation pages the role can access', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CommandPalette::class)->call('activate')->set('query', '/müşteri')->assertSee(__('customers.plural'));
});

it('escapes record titles instead of rendering markup', function () {
    $this->actingAs(User::factory()->owner()->create());
    paletteCustomer('<script>alert(1)</script> Firma');

    Livewire::test(CommandPalette::class)->call('activate')
        ->set('query', 'script')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertSeeHtml('&lt;<mark>script</mark>&gt;');
});

it('isolates a failing section from the others', function () {
    $this->actingAs(User::factory()->owner()->create());
    paletteCustomer('Yalitim Firma');
    app()->instance(PaletteCatalog::class, new class extends PaletteCatalog
    {
        public function __construct() {}

        public function sections(User $user, SearchQuery $query): array
        {
            throw new RuntimeException('katalog hatasi');
        }
    });

    Livewire::test(CommandPalette::class)->call('activate')
        ->set('query', 'Yalitim')
        ->assertSee(__('search_panel.notices.section_error'))
        ->assertSeeHtml('<mark>Yalitim</mark> Firma');
});

it('remembers an opened record and caps the recents list', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);
    config(['panel.search.recent_limit' => 3]);

    foreach (range(1, 5) as $n) {
        $customer = paletteCustomer("Son Firma {$n}");
        Livewire::test(CommandPalette::class)->call('activate')->call('remember', SearchEntityType::Customer->value, $customer->public_id);
    }

    expect(SearchRecentItem::where('user_id', $user->id)->count())->toBe(3);

    Livewire::test(CommandPalette::class)->call('activate')->assertSee('Son Firma 5')->assertDontSee('Son Firma 1');
});

it('refuses to remember a record the user cannot view', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);

    Livewire::test(CommandPalette::class)->call('activate')->call('remember', SearchEntityType::Customer->value, '01ARZ3NDEKTSV4RRFFQ69G5FAV');

    expect(SearchRecentItem::count())->toBe(0);
});

it('rebuilds the index with search:reindex and prunes orphans', function () {
    $customer = paletteCustomer('Yeniden Firma');
    SearchDocument::query()->delete();
    SearchDocument::factory()->create(['entity_public_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'entity_type' => SearchEntityType::Customer, 'title' => 'Yetim']);

    $this->artisan('search:reindex', ['--entity' => 'customer'])->assertSuccessful();

    expect(SearchDocument::where('entity_public_id', $customer->public_id)->exists())->toBeTrue()
        ->and(SearchDocument::where('title', 'Yetim')->exists())->toBeFalse();

    $this->artisan('search:reindex', ['--entity' => 'nope'])->assertFailed();
});

it('opens a record through the palette: records it as recent and redirects to its page', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);
    $customer = paletteCustomer('Acilan Firma');

    Livewire::test(CommandPalette::class)->call('activate')
        ->call('open', SearchEntityType::Customer->value, $customer->public_id)
        ->assertRedirect();

    expect(SearchRecentItem::where('user_id', $user->id)->where('entity_public_id', $customer->public_id)->exists())->toBeTrue();
});

it('does not redirect to a record the user may not view', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CommandPalette::class)->call('activate')
        ->call('open', SearchEntityType::Customer->value, '01ARZ3NDEKTSV4RRFFQ69G5FAV')
        ->assertNoRedirect();
});
