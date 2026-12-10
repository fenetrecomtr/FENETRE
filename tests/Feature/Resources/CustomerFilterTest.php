<?php

use App\Filament\Resources\Customers\Filters\CustomerFilters;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\SavedFilter;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs($this->user = User::factory()->owner()->create());

    $this->acme = Customer::create(['type' => 'organization', 'name' => 'Acme', 'locale' => 'tr', 'country_code' => 'TR', 'city' => 'Ankara', 'email' => 'a@example.com', 'status' => 'active']);
    $this->acme->installations()->createMany([['label' => 'Bir'], ['label' => 'İki']]);
    $this->ayse = Customer::create(['type' => 'individual', 'name' => 'Ayşe', 'locale' => 'de', 'country_code' => 'DE', 'city' => 'Berlin', 'phone' => '+491700000000', 'status' => 'passive']);
    $this->bolt = Customer::create(['type' => 'organization', 'name' => 'Bolt', 'locale' => 'en', 'status' => 'active']);
    $this->bolt->installations()->create(['label' => 'Tek']);
});

function listed(array $filters, string $tab = 'all')
{
    return Livewire::test(ListCustomers::class)->set('activeTab', $tab)->set('tableFilters', $filters);
}

it('combines filters with AND logic', function () {
    listed(['type' => ['values' => ['organization']], 'status' => ['values' => ['active']], 'country_code' => ['values' => ['TR']]])
        ->assertCanSeeTableRecords([$this->acme])
        ->assertCanNotSeeTableRecords([$this->ayse, $this->bolt]);
});

it('filters by installation presence and count range', function () {
    listed(['has_installations' => ['value' => '0']])->assertCanSeeTableRecords([$this->ayse])->assertCanNotSeeTableRecords([$this->acme, $this->bolt]);
    listed(['installations_range' => ['min' => 2, 'max' => null]])->assertCanSeeTableRecords([$this->acme])->assertCanNotSeeTableRecords([$this->bolt, $this->ayse]);
    listed(['installations_range' => ['min' => 1, 'max' => 1]])->assertCanSeeTableRecords([$this->bolt])->assertCanNotSeeTableRecords([$this->acme, $this->ayse]);
});

it('filters by email and phone presence, city and locale', function () {
    listed(['has_email' => ['value' => '1']])->assertCanSeeTableRecords([$this->acme])->assertCanNotSeeTableRecords([$this->ayse, $this->bolt]);
    listed(['has_phone' => ['value' => '1']])->assertCanSeeTableRecords([$this->ayse])->assertCanNotSeeTableRecords([$this->acme]);
    listed(['city' => ['values' => ['Berlin']]])->assertCanSeeTableRecords([$this->ayse])->assertCanNotSeeTableRecords([$this->acme]);
    listed(['locale' => ['values' => ['en']]])->assertCanSeeTableRecords([$this->bolt])->assertCanNotSeeTableRecords([$this->acme]);
});

it('filters by created date range and shows trashed records on request', function () {
    $this->acme->forceFill(['created_at' => '2020-01-15 10:00:00'])->saveQuietly();

    listed(['created_at_range' => ['from' => '2020-01-01', 'until' => '2020-12-31']])
        ->assertCanSeeTableRecords([$this->acme])->assertCanNotSeeTableRecords([$this->ayse]);

    $this->bolt->delete();
    listed([])->assertCanNotSeeTableRecords([$this->bolt]);
    listed(['trashed' => ['value' => '1']])->assertCanSeeTableRecords([$this->bolt]);
});

it('reports active filter indicators', function () {
    listed(['installations_range' => ['min' => 2, 'max' => 5], 'type' => ['values' => ['individual']]])
        ->assertSee(trans_choice('filters.installations_min', 2))
        ->assertSee(trans_choice('filters.installations_max', 5));
});

it('provides quick tabs with counts', function () {
    $tabs = Livewire::test(ListCustomers::class)->instance()->getTabs();

    expect(array_keys($tabs))->toBe(['all', 'active', 'passive', 'organizations', 'individuals'])
        ->and(collect($tabs)->map(fn ($tab) => $tab->getBadge())->all())
        ->toEqual(['all' => 3, 'active' => 2, 'passive' => 1, 'organizations' => 2, 'individuals' => 1]);

    Livewire::test(ListCustomers::class)->set('activeTab', 'passive')
        ->assertCanSeeTableRecords([$this->ayse])->assertCanNotSeeTableRecords([$this->acme, $this->bolt]);
    Livewire::test(ListCustomers::class)->set('activeTab', 'organizations')
        ->assertCanSeeTableRecords([$this->acme, $this->bolt])->assertCanNotSeeTableRecords([$this->ayse]);
});

it('saves, applies and deletes a named filter set', function () {
    Livewire::test(ListCustomers::class)
        ->set('tableFilters', ['type' => ['values' => ['individual']]])
        ->callAction('saveFilter', ['name' => 'Kişiler']);

    $saved = SavedFilter::sole();
    expect($saved->user_id)->toBe($this->user->id)->and($saved->public_id)->toHaveLength(26);

    Livewire::test(ListCustomers::class)
        ->callAction('applySavedFilter', ['filter' => $saved->public_id])
        ->assertCanSeeTableRecords([$this->ayse])->assertCanNotSeeTableRecords([$this->acme, $this->bolt]);

    Livewire::test(ListCustomers::class)->callAction('deleteSavedFilter', ['filter' => $saved->public_id]);
    expect(SavedFilter::count())->toBe(0);
});

it('isolates saved filters between users', function () {
    $other = User::factory()->owner()->create();
    $foreign = SavedFilter::create(['user_id' => $other->id, 'scope' => 'customers', 'name' => 'Gizli', 'filters' => []]);

    // Kullanıcının kendi filtresi yokken iki eylem de gizlidir.
    Livewire::test(ListCustomers::class)
        ->assertActionHidden('applySavedFilter')
        ->assertActionHidden('deleteSavedFilter');

    // Kendi filtresi olunca eylemler görünür; yabancı kimlikle çağrı sahiplik denetiminde (404) düşer.
    SavedFilter::create(['user_id' => $this->user->id, 'scope' => 'customers', 'name' => 'Benim', 'filters' => []]);

    Livewire::test(ListCustomers::class)
        ->assertActionVisible('applySavedFilter')
        ->assertActionVisible('deleteSavedFilter');

    Livewire::test(ListCustomers::class)
        ->callAction('applySavedFilter', ['filter' => $foreign->public_id])
        ->assertHasActionErrors(['filter']);

    Livewire::test(ListCustomers::class)
        ->callAction('deleteSavedFilter', ['filter' => $foreign->public_id])
        ->assertHasActionErrors(['filter']);
    expect(SavedFilter::whereKey($foreign->id)->exists())->toBeTrue();
});

it('includes records created at the very end of the until day without using whereDate', function () {
    $this->acme->forceFill(['created_at' => '2020-03-10 23:59:59'])->saveQuietly();
    $this->bolt->forceFill(['created_at' => '2020-03-11 00:00:00'])->saveQuietly();
    $this->ayse->forceFill(['created_at' => '2020-03-09 23:59:59'])->saveQuietly();

    listed(['created_at_range' => ['from' => '2020-03-10', 'until' => '2020-03-10']])
        ->assertCanSeeTableRecords([$this->acme])
        ->assertCanNotSeeTableRecords([$this->bolt, $this->ayse]);

    $sql = collect(CustomerFilters::make())->first(fn ($filter) => $filter->getName() === 'created_at_range');
    $query = $sql->apply(Customer::query(), ['from' => '2020-03-10', 'until' => '2020-03-10'])->toRawSql();
    expect($query)->not->toContain('date(')->and($query)->toContain("< '2020-03-11 00:00:00'");
});

it('searches cities and countries on the server with a result limit', function () {
    foreach (range(1, 60) as $i) {
        Customer::create(['type' => 'individual', 'name' => "Kişi {$i}", 'city' => "Şehir {$i}", 'locale' => 'tr', 'status' => 'active']);
    }

    $filters = collect(CustomerFilters::make())->keyBy(fn ($filter) => $filter->getName());

    $cities = $filters['city']->getSearchResultsUsingCallback();
    expect($cities('Şehir'))->toHaveCount(50)
        ->and($cities('Berl'))->toBe(['Berlin' => 'Berlin'])
        ->and($cities('%'))->toBe([])
        ->and($filters['city']->getOptionLabelsUsingCallback()(['Ankara']))->toBe(['Ankara' => 'Ankara']);

    $countries = $filters['country_code']->getSearchResultsUsingCallback();
    expect($countries('DE'))->toHaveKey('DE')->and($countries('DE'))->not->toHaveKey('TR')
        ->and($filters['country_code']->getOptionLabelsUsingCallback()(['TR', 'ZZ']))->toHaveKey('ZZ', 'ZZ');
});

it('caps saved filters per user and their payload size', function () {
    foreach (range(1, SavedFilter::MAX_PER_USER) as $i) {
        SavedFilter::create(['user_id' => $this->user->id, 'scope' => 'customers', 'name' => "Kayıt {$i}", 'filters' => []]);
    }

    Livewire::test(ListCustomers::class)
        ->set('tableFilters', ['type' => ['values' => ['individual']]])
        ->callAction('saveFilter', ['name' => 'Fazla']);
    expect(SavedFilter::where('name', 'Fazla')->exists())->toBeFalse();

    // Var olan adı güncellemek sınıra takılmaz.
    Livewire::test(ListCustomers::class)
        ->set('tableFilters', ['type' => ['values' => ['individual']]])
        ->callAction('saveFilter', ['name' => 'Kayıt 1']);
    expect(SavedFilter::where('name', 'Kayıt 1')->sole()->filters)->toHaveKey('type');

    SavedFilter::query()->delete();
    expect(fn () => SavedFilter::store($this->user->id, 'customers', 'Büyük', ['x' => str_repeat('a', SavedFilter::MAX_FILTERS_BYTES)]))
        ->toThrow(ValidationException::class);
});

it('ignores filter fields that no longer exist when applying a saved filter', function () {
    $saved = SavedFilter::create(['user_id' => $this->user->id, 'scope' => 'customers', 'name' => 'Eski', 'filters' => [
        'type' => ['values' => ['individual']],
        'removed_field' => ['value' => 'x'],
    ]]);

    Livewire::test(ListCustomers::class)
        ->callAction('applySavedFilter', ['filter' => $saved->public_id])
        ->assertHasNoActionErrors()
        ->assertCanSeeTableRecords([$this->ayse])
        ->assertCanNotSeeTableRecords([$this->acme, $this->bolt]);
});
