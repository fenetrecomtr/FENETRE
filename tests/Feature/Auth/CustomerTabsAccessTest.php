<?php

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingInvoicesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingLedgerRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingOrdersRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingSubscriptionsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\ContactsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\InstallationsRelationManager;
use App\Filament\Resources\Customers\RelationManagers\LicensesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\MonitoringStatusRelationManager;
use App\Filament\Resources\Customers\RelationManagers\SupportRelationManager;
use App\Models\Customer;
use App\Models\User;
use Filament\Facades\Filament;

/*
 * Müşteri 360: sekme sırası sabittir ve her sekme yalnız ilgili alanın görüntüleme iznine sahip role görünür.
 */

beforeEach(fn () => Filament::setCurrentPanel('admin'));

/** @return list<class-string> Rol için sayfada görünen ilişki yöneticileri (sırasıyla). */
function visibleCustomerTabs(User $user, Customer $customer): array
{
    test()->actingAs($user);

    return array_values(array_filter(
        CustomerResource::getRelations(),
        fn (string $manager): bool => $manager::canViewForRecord($customer, ViewCustomer::class),
    ));
}

it('keeps a stable tab order with activities last', function () {
    expect(CustomerResource::getRelations())->toBe([
        ContactsRelationManager::class,
        InstallationsRelationManager::class,
        LicensesRelationManager::class,
        BillingSubscriptionsRelationManager::class,
        BillingOrdersRelationManager::class,
        BillingInvoicesRelationManager::class,
        BillingLedgerRelationManager::class,
        SupportRelationManager::class,
        MonitoringStatusRelationManager::class,
        ActivitiesRelationManager::class,
    ]);
});

it('shows every tab to the owner', function () {
    $customer = Customer::create(['type' => 'organization', 'name' => 'Sekme A.Ş.', 'locale' => 'tr']);

    expect(visibleCustomerTabs(User::factory()->owner()->create(), $customer))->toHaveCount(10);
});

it('hides billing, ledger, support, monitoring and activity tabs from an editor', function () {
    $customer = Customer::create(['type' => 'organization', 'name' => 'Sekme A.Ş.', 'locale' => 'tr']);

    $tabs = visibleCustomerTabs(User::factory()->editor()->create(), $customer);

    expect($tabs)->not->toContain(BillingInvoicesRelationManager::class)
        ->and($tabs)->not->toContain(BillingLedgerRelationManager::class)
        ->and($tabs)->not->toContain(SupportRelationManager::class)
        ->and($tabs)->not->toContain(MonitoringStatusRelationManager::class)
        ->and($tabs)->not->toContain(ActivitiesRelationManager::class)
        ->and($tabs)->not->toContain(LicensesRelationManager::class);
});

it('never shows the ledger or activity log to support or viewer roles beyond their permissions', function () {
    $customer = Customer::create(['type' => 'organization', 'name' => 'Sekme A.Ş.', 'locale' => 'tr']);

    foreach ([User::factory()->viewer()->create(), User::factory()->support()->create()] as $user) {
        expect(visibleCustomerTabs($user, $customer))->not->toContain(ActivitiesRelationManager::class);
    }

    // Defter sekmesi izne bağlıdır: izni olmayan görüntüleyici göremez.
    expect(visibleCustomerTabs(User::factory()->viewer()->create(), $customer))->not->toContain(BillingLedgerRelationManager::class);
});
