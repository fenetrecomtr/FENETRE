<?php

use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\LicensesRelationManager;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Models\Customer;
use App\Models\License;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('lists only the customer licenses with a link to the license page', function () {
    test()->actingAs(User::factory()->admin()->create());
    $license = License::factory()->create();
    $other = License::factory()->create();

    Livewire::test(LicensesRelationManager::class, ['ownerRecord' => $license->customer, 'pageClass' => ViewCustomer::class])
        ->assertCanSeeTableRecords([$license])
        ->assertCanNotSeeTableRecords([$other])
        ->assertDontSee($license->key);
});

it('is discovered as a customer tab and hidden from roles without license access', function () {
    $customer = Customer::create(['type' => 'organization', 'name' => 'Sekme A.Ş.', 'locale' => 'tr']);

    test()->actingAs(User::factory()->admin()->create());
    expect(LicensesRelationManager::canViewForRecord($customer, ViewCustomer::class))->toBeTrue();

    test()->actingAs(User::factory()->editor()->create());
    expect(LicensesRelationManager::canViewForRecord($customer, ViewCustomer::class))->toBeFalse();
});

it('links the create action to the license form with the customer preselected', function () {
    test()->actingAs(User::factory()->admin()->create());
    $customer = Customer::create(['type' => 'organization', 'name' => 'Sekme A.Ş.', 'locale' => 'tr']);

    Livewire::test(LicensesRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class])
        ->assertActionHasUrl(TestAction::make('createLicense')->table(), LicenseResource::getUrl('create', ['customer' => $customer->public_id]));
});
