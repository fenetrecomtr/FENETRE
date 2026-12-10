<?php

use App\Enums\CustomerType;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\RelationManagers\ContactsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\InstallationsRelationManager;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Installation;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

function makeCustomer(array $attributes = []): Customer
{
    return Customer::create(array_merge([
        'type' => 'organization',
        'name' => 'Örnek A.Ş.',
        'locale' => 'tr',
    ], $attributes));
}

it('creates an individual customer through the wizard', function () {
    Livewire::test(CreateCustomer::class)
        ->fillForm(['type' => 'individual', 'name' => 'Ayşe Yılmaz', 'email' => 'ayse@example.com', 'locale' => 'tr'])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::where('email', 'ayse@example.com')->sole();
    expect($customer->type)->toBe(CustomerType::Individual)
        ->and($customer->public_id)->toHaveLength(26)
        ->and($customer->created_by)->not->toBeNull();
});

it('shows organization-only fields only for organizations', function () {
    Livewire::test(CreateCustomer::class)
        ->fillForm(['type' => 'individual'])
        ->assertFormFieldIsHidden('legal_name')
        ->fillForm(['type' => 'organization'])
        ->assertFormFieldIsVisible('legal_name')
        ->assertFormFieldIsVisible('tax_number');
});

it('validates customer fields', function () {
    Livewire::test(CreateCustomer::class)
        ->fillForm(['name' => '', 'email' => 'bozuk', 'phone' => 'abc', 'locale' => 'xx'])
        ->call('create')
        ->assertHasFormErrors(['name', 'email', 'phone', 'locale']);
});

it('allows several installations per customer and protects them from hard delete', function () {
    $customer = makeCustomer();
    $customer->installations()->createMany([['label' => 'Merkez'], ['label' => 'Şube', 'domain' => 'sube.example.com']]);

    expect($customer->installations()->count())->toBe(2);

    $customer->delete();
    expect(Installation::count())->toBe(2);

    expect(fn () => $customer->forceDelete())->toThrow(QueryException::class);
});

it('keeps a single primary contact in both directions', function () {
    $customer = makeCustomer();
    $first = $customer->contacts()->create(['name' => 'Bir', 'is_primary' => true]);
    $second = $customer->contacts()->create(['name' => 'İki', 'is_primary' => true]);

    expect($first->fresh()->is_primary)->toBeFalse()->and($second->fresh()->is_primary)->toBeTrue();

    $first->fresh()->update(['is_primary' => true]);

    expect($first->fresh()->is_primary)->toBeTrue()->and($second->fresh()->is_primary)->toBeFalse();
    expect(CustomerContact::where('customer_id', $customer->id)->where('is_primary', true)->count())->toBe(1);
});

it('manages contacts and installations through relation managers', function () {
    $customer = makeCustomer();

    Livewire::test(ContactsRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => EditCustomer::class])
        ->callAction(TestAction::make('create')->table(), ['name' => 'Kişi', 'email' => 'kisi@example.com'])
        ->assertHasNoActionErrors();

    Livewire::test(InstallationsRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => EditCustomer::class])
        ->callAction(TestAction::make('create')->table(), ['label' => 'Test', 'domain' => 'test.example.com'])
        ->assertHasNoActionErrors();

    expect($customer->contacts()->count())->toBe(1)->and($customer->installations()->count())->toBe(1);
});

it('uses a readable name-based key in record URLs, never the ULID', function () {
    $customer = makeCustomer();

    $url = CustomerResource::getUrl('edit', ['record' => $customer]);

    expect($url)->toContain(Str::slug($customer->name))->and($url)->not->toContain($customer->public_id);
    $this->get($url)->assertOk();
    $this->get(CustomerResource::getUrl('edit', ['record' => $customer->public_id]))->assertOk();
});

it('finds customers through global search attributes', function () {
    $match = makeCustomer(['name' => 'Benzersiz Kuruluş', 'email' => 'iletisim@benzersiz.test']);
    $other = makeCustomer(['name' => 'Başka Şirket', 'email' => 'iletisim@baska.test']);

    Livewire::test(ListCustomers::class)
        ->searchTable('Benzersiz')
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other]);

    $results = CustomerResource::getGlobalSearchResults('benzersiz.test');
    expect($results)->toHaveCount(1);
});

it('lets the status be changed from the edit form', function () {
    $customer = makeCustomer();

    Livewire::test(EditCustomer::class, ['record' => $customer->public_id])
        ->fillForm(['status' => 'passive'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($customer->fresh()->status->value)->toBe('passive');
});

it('offers no permanent delete in the UI because records are protected by foreign keys', function () {
    $customer = makeCustomer();

    Livewire::test(EditCustomer::class, ['record' => $customer->public_id])
        ->assertActionDoesNotExist('forceDelete');
});
