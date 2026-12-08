<?php

use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\BillingInvoicesRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingLedgerRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingOrdersRelationManager;
use App\Filament\Resources\Customers\RelationManagers\BillingSubscriptionsRelationManager;
use App\Filament\Resources\Modules\Pages\EditModule;
use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Models\Billing\Invoice;
use App\Models\Billing\LedgerEntry;
use App\Models\User;
use App\Services\Billing\Invoicing\InvoiceService;
use Livewire\Livewire;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    $this->scenario = new PurchaseScenario;
    PurchaseScenario::captureNotifications();
    $this->actingAs(User::factory()->owner()->create());
});

it('adds the billing tabs to the customer page', function () {
    $customer = $this->scenario->customer;

    foreach ([BillingOrdersRelationManager::class, BillingSubscriptionsRelationManager::class, BillingInvoicesRelationManager::class, BillingLedgerRelationManager::class] as $manager) {
        expect($manager::canViewForRecord($customer, ViewCustomer::class))->toBeTrue();
    }
});

it('lists the customer\'s own orders, subscriptions, invoices and ledger rows only', function () {
    ['order' => $order, 'subscription' => $subscription] = $this->scenario->purchase();
    $invoice = Invoice::query()->where('order_id', $order->id)->sole();
    $stranger = Invoice::factory()->issuedWithLine('INV-2026-000777')->create(['customer_id' => BillingFixtures::customer('DE')->id]);
    $customer = $this->scenario->customer;

    $args = ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class];

    Livewire::test(BillingOrdersRelationManager::class, $args)->assertCanSeeTableRecords([$order]);
    Livewire::test(BillingSubscriptionsRelationManager::class, $args)->assertCanSeeTableRecords([$subscription]);
    Livewire::test(BillingInvoicesRelationManager::class, $args)->assertCanSeeTableRecords([$invoice])->assertCanNotSeeTableRecords([$stranger]);
    Livewire::test(BillingLedgerRelationManager::class, $args)->assertCanSeeTableRecords(LedgerEntry::query()->where('customer_id', $customer->id)->get());
});

it('shows the receivable balance per currency above the ledger tab', function () {
    $this->scenario->placeOrder();
    $order = $this->scenario->placeOrder();
    app(InvoiceService::class)->issueForOrder($order);

    Livewire::test(BillingLedgerRelationManager::class, ['ownerRecord' => $this->scenario->customer, 'pageClass' => ViewCustomer::class])
        ->assertSee(__('billing_panel.customer_tab.balance', ['amounts' => '']));
});

it('hides the billing tabs from roles without billing permissions', function () {
    $this->actingAs(User::factory()->editor()->create());

    expect(BillingOrdersRelationManager::canViewForRecord($this->scenario->customer, ViewCustomer::class))->toBeFalse()
        ->and(BillingInvoicesRelationManager::canViewForRecord($this->scenario->customer, ViewCustomer::class))->toBeFalse()
        ->and(BillingLedgerRelationManager::canViewForRecord($this->scenario->customer, ViewCustomer::class))->toBeFalse();
});

it('edits trial days and purchasability on plans and modules', function () {
    Livewire::test(EditPlan::class, ['record' => $this->scenario->plan->public_id])
        ->fillForm(['trial_days' => 14, 'is_purchasable' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->scenario->plan->refresh()->trial_days)->toBe(14)
        ->and($this->scenario->plan->is_purchasable)->toBeFalse();

    Livewire::test(EditModule::class, ['record' => $this->scenario->module->public_id ?? $this->scenario->module->getRouteKey()])
        ->fillForm(['trial_days' => 7])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->scenario->module->refresh()->trial_days)->toBe(7);
});

it('rejects a negative trial period', function () {
    Livewire::test(EditPlan::class, ['record' => $this->scenario->plan->public_id])
        ->fillForm(['trial_days' => -1])
        ->call('save')
        ->assertHasFormErrors(['trial_days']);
});
