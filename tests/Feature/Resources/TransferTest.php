<?php

use App\Filament\Exports\CustomerExporter;
use App\Filament\Imports\CustomerImporter;
use App\Models\Customer;
use App\Models\User;

beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

it('exports customer rows with the expected columns', function () {
    $customer = Customer::create(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'email' => 'a@example.com', 'locale' => 'tr', 'city' => 'İzmir']);

    $row = CustomerExporter::test()->export($customer);

    expect($row)->toContain('Örnek A.Ş.', 'a@example.com', 'organization', 'active', 'İzmir')
        ->and($row)->toContain($customer->public_id);
});

it('imports a new customer with sensible defaults', function () {
    $import = CustomerImporter::test(['name' => 'name', 'email' => 'email', 'type' => 'type'])
        ->import(['name' => 'Yeni Kişi', 'email' => 'yeni@example.com', 'type' => '']);

    $import->assertImported()->assertHasNoRowFailure();

    $customer = Customer::where('email', 'yeni@example.com')->sole();
    expect($customer->type->value)->toBe('individual')->and($customer->locale)->toBe(config('locales.default'));
});

it('updates the existing customer when the email matches', function () {
    Customer::create(['type' => 'individual', 'name' => 'Eski Ad', 'email' => 'ayni@example.com', 'locale' => 'de']);

    CustomerImporter::test(['name' => 'name', 'email' => 'email'])
        ->import(['name' => 'Yeni Ad', 'email' => 'ayni@example.com'])
        ->assertImported();

    expect(Customer::count())->toBe(1)
        ->and(Customer::first()->name)->toBe('Yeni Ad')
        ->and(Customer::first()->locale)->toBe('de');
});

it('reports invalid rows instead of importing them', function () {
    $import = CustomerImporter::test(['name' => 'name', 'email' => 'email', 'country_code' => 'country_code'])
        ->import(['name' => '', 'email' => 'bozuk', 'country_code' => 'TURKEY']);

    expect($import->errors()->keys())->toContain('name', 'email', 'country_code')
        ->and(Customer::count())->toBe(0);
});

it('neutralizes spreadsheet formulas on export', function () {
    $customer = Customer::create(['type' => 'individual', 'name' => '=HYPERLINK("http://x")', 'locale' => 'tr']);

    $row = CustomerExporter::test()->export($customer);

    // Değer silinmez, başına kesme işareti eklenerek metne çevrilir.
    expect($row)->not->toContain('=HYPERLINK("http://x")')
        ->and(collect($row)->first(fn ($cell): bool => str_contains((string) $cell, 'HYPERLINK')))->toBe('\'=HYPERLINK("http://x")');
});

it('imports without a type column and uppercases the country code', function () {
    CustomerImporter::test(['name' => 'name', 'country_code' => 'country_code'])
        ->import(['name' => 'Tipsiz Kişi', 'country_code' => 'tr'])
        ->assertImported();

    expect(Customer::sole()->country_code)->toBe('TR');
});

it('rejects rows with a malformed phone number or an unknown country code', function () {
    $import = CustomerImporter::test(['name' => 'name', 'phone' => 'phone', 'country_code' => 'country_code'])
        ->import(['name' => 'Telefonlu', 'phone' => 'abc', 'country_code' => 'ZZ']);

    expect($import->errors()->keys())->toContain('phone', 'country_code')
        ->and(Customer::count())->toBe(0);
});

it('refuses to import over a soft-deleted customer with the same email', function () {
    $deleted = Customer::create(['type' => 'individual', 'name' => 'Silinmiş', 'email' => 'silinmis@example.com', 'locale' => 'tr']);
    $deleted->delete();

    CustomerImporter::test(['name' => 'name', 'email' => 'email'])
        ->import(['name' => 'Yeni Ad', 'email' => 'silinmis@example.com']);

    expect(Customer::withTrashed()->count())->toBe(1)
        ->and(Customer::withTrashed()->first()->name)->toBe('Silinmiş');
});
