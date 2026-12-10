<?php

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Plans\PlanResource;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Plan;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;

beforeEach(function () {
    $this->actingAs(User::factory()->owner()->create());
    Filament::setCurrentPanel('admin');
});

/** @return list<string> Sonuç başlıkları. */
function titles(iterable $results): array
{
    return collect($results)->map(fn (GlobalSearchResult $result): string => (string) $result->title)->values()->all();
}

it('does not match JSON language keys when searching translated names', function () {
    Plan::create(['code' => 'starter', 'name' => ['tr' => 'Başlangıç', 'en' => 'Starter']]);
    Plan::create(['code' => 'business', 'name' => ['tr' => 'İşletme', 'en' => 'Business']]);
    Module::create(['key' => 'accounting', 'name' => ['tr' => 'Muhasebe', 'en' => 'Bookkeeping']]);

    expect(PlanResource::getGlobalSearchResults('tr'))->toBeEmpty()
        ->and(ModuleResource::getGlobalSearchResults('en'))->toBeEmpty();
});

it('finds plans and modules by a name in any language, case-insensitively', function () {
    Plan::create(['code' => 'starter', 'name' => ['tr' => 'Başlangıç', 'de' => 'Einstieg']]);
    Module::create(['key' => 'accounting', 'name' => ['tr' => 'Muhasebe', 'fr' => 'Comptabilité']]);

    expect(titles(PlanResource::getGlobalSearchResults('EINSTIEG')))->toHaveCount(1)
        ->and(titles(ModuleResource::getGlobalSearchResults('comptabilité')))->toHaveCount(1)
        ->and(PlanResource::getGlobalSearchResults('Muhasebe'))->toBeEmpty();
});

it('finds names starting with the Turkish dotted capital I', function () {
    Plan::create(['code' => 'advanced', 'name' => ['tr' => 'İleri', 'en' => 'Advanced']]);

    expect(titles(PlanResource::getGlobalSearchResults('İleri')))->toHaveCount(1);
});

it('finds plans and modules by code and key', function () {
    Plan::create(['code' => 'starter', 'name' => ['tr' => 'Başlangıç']]);
    Module::create(['key' => 'accounting', 'name' => ['tr' => 'Muhasebe']]);

    expect(PlanResource::getGlobalSearchResults('starter'))->toHaveCount(1)
        ->and(ModuleResource::getGlobalSearchResults('accounting'))->toHaveCount(1);
});

it('treats LIKE wildcards in the search term literally', function () {
    Plan::create(['code' => 'starter', 'name' => ['tr' => 'Başlangıç']]);

    expect(PlanResource::getGlobalSearchResults('%'))->toBeEmpty()
        ->and(PlanResource::getGlobalSearchResults('_'))->toBeEmpty();
});

it('finds customers by name, email, phone, tax number, city and contact', function (string $term) {
    $customer = Customer::create([
        'type' => 'organization',
        'name' => 'Örnek A.Ş.',
        'legal_name' => 'Örnek Teknoloji Anonim Şirketi',
        'email' => 'info@ornek.test',
        'phone' => '+905321234567',
        'tax_number' => '1234567890',
        'city' => 'Ankara',
        'locale' => 'tr',
    ]);
    $customer->contacts()->create(['name' => 'Ayşe Kaya', 'email' => 'ayse@ornek.test', 'is_primary' => true]);
    Customer::create(['type' => 'organization', 'name' => 'Başka Ltd.', 'locale' => 'tr']);

    expect(titles(CustomerResource::getGlobalSearchResults($term)))->toBe(['Örnek A.Ş.']);
})->with(['Örnek', 'Teknoloji', 'info@ornek.test', '5321234567', '1234567890', 'ankara', 'Ayşe Kaya', 'ayse@ornek.test']);

it('limits results per group and offers a quick edit action', function () {
    foreach (range(1, 12) as $number) {
        Customer::create(['type' => 'organization', 'name' => "Toplu Müşteri {$number}", 'locale' => 'tr']);
    }

    $results = CustomerResource::getGlobalSearchResults('Toplu');

    expect($results)->toHaveCount(8)
        ->and($results->first()->actions)->toHaveCount(1)
        ->and($results->first()->actions[0]->getName())->toBe('edit');
});
