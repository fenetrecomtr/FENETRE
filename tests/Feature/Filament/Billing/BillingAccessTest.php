<?php

use App\Filament\Pages\Billing\ManageBillingSettings;
use App\Filament\Resources\Billing\Coupons\CouponResource;
use App\Filament\Resources\Billing\Disputes\PaymentDisputeResource;
use App\Filament\Resources\Billing\ExchangeRates\ExchangeRateResource;
use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use App\Filament\Resources\Billing\Ledger\LedgerEntryResource;
use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Billing\Payments\PaymentResource;
use App\Filament\Resources\Billing\Refunds\RefundResource;
use App\Filament\Resources\Billing\Subscriptions\SubscriptionResource;
use App\Filament\Resources\Billing\TaxRates\TaxRateResource;
use App\Filament\Resources\Billing\WebhookEvents\PaymentEventResource;
use App\Models\User;

/*
| Yetki matrisi (blueprints/website-billing-payments.md §14): her rol hangi faturalama kaynağını görür, kim oluşturur.
| `canViewAny()` politika üzerinden `billing.*` izinlerini okur; Sahip `Gate::before` ile hepsini görür.
*/

dataset('billing resources', [
    'orders' => [OrderResource::class],
    'subscriptions' => [SubscriptionResource::class],
    'payments' => [PaymentResource::class],
    'invoices' => [InvoiceResource::class],
    'refunds' => [RefundResource::class],
    'disputes' => [PaymentDisputeResource::class],
    'coupons' => [CouponResource::class],
    'ledger' => [LedgerEntryResource::class],
    'events' => [PaymentEventResource::class],
    'tax rates' => [TaxRateResource::class],
    'rates' => [ExchangeRateResource::class],
]);

it('lets the owner and admin open every billing resource', function (string $resource) {
    foreach (['owner', 'admin'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create());

        expect($resource::canViewAny())->toBeTrue("{$role} should see {$resource}");
    }
})->with('billing resources');

it('hides every billing resource from editors', function (string $resource) {
    $this->actingAs(User::factory()->editor()->create());

    expect($resource::canViewAny())->toBeFalse();
})->with('billing resources');

it('keeps the ledger, webhook events, tax rates and rates away from viewers', function (string $resource) {
    $this->actingAs(User::factory()->viewer()->create());

    expect($resource::canViewAny())->toBeFalse();
})->with([LedgerEntryResource::class, PaymentEventResource::class, TaxRateResource::class, ExchangeRateResource::class]);

it('gives support read access to orders, invoices and the ledger but not to coupons or webhook events', function () {
    $this->actingAs(User::factory()->support()->create());

    expect(OrderResource::canViewAny())->toBeTrue()
        ->and(InvoiceResource::canViewAny())->toBeTrue()
        ->and(LedgerEntryResource::canViewAny())->toBeTrue()
        ->and(CouponResource::canViewAny())->toBeFalse()
        ->and(PaymentEventResource::canViewAny())->toBeFalse();
});

it('never allows creating, editing or deleting financial records from the panel', function (string $resource) {
    $this->actingAs(User::factory()->owner()->create());
    $record = new ($resource::getModel());

    expect($resource::canCreate())->toBeFalse()
        ->and($resource::canEdit($record))->toBeFalse()
        ->and($resource::canDelete($record))->toBeFalse()
        ->and($resource::canDeleteAny())->toBeFalse();
})->with([OrderResource::class, SubscriptionResource::class, PaymentResource::class, InvoiceResource::class, RefundResource::class, LedgerEntryResource::class, PaymentEventResource::class, PaymentDisputeResource::class, ExchangeRateResource::class]);

it('lets only the owner create or change tax rates', function () {
    $rate = new (TaxRateResource::getModel());

    $this->actingAs(User::factory()->admin()->create());
    expect(TaxRateResource::canCreate())->toBeFalse()
        ->and(TaxRateResource::canEdit($rate))->toBeFalse();

    $this->actingAs(User::factory()->owner()->create());
    expect(TaxRateResource::canCreate())->toBeTrue()
        ->and(TaxRateResource::canEdit($rate))->toBeTrue();
});

it('shows the billing settings page only to users with the view permission and never prints secrets', function () {
    config(['billing.gateways.stripe.secret_key' => 'sk_test_super_secret_value', 'billing.gateways.iyzico.secret_key' => 'iyz-secret-value', 'billing.gateways.iyzico.api_key' => 'iyz-api-value']);

    $this->actingAs(User::factory()->viewer()->create());
    expect(ManageBillingSettings::canAccess())->toBeFalse();

    $this->actingAs(User::factory()->admin()->create());
    expect(ManageBillingSettings::canAccess())->toBeTrue();

    $this->get('/admin/billing-settings')
        ->assertOk()
        ->assertSee(__('billing_panel.settings.configured'))
        ->assertDontSee('sk_test_super_secret_value')
        ->assertDontSee('iyz-secret-value')
        ->assertDontSee('iyz-api-value');
});

it('lists the resources under the billing and system navigation groups', function () {
    $this->actingAs(User::factory()->owner()->create());

    expect(OrderResource::getNavigationGroup())->toBe(__('navigation.billing'))
        ->and(TaxRateResource::getNavigationGroup())->toBe(__('navigation.system'));
});
