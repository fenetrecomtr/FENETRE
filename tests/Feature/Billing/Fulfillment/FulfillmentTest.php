<?php

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\GrantSource;
use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\Licensing\LicenseStatus;
use App\Enums\Licensing\ModuleRequestStatus;
use App\Models\Billing\Invoice;
use App\Models\Billing\Refund;
use App\Models\License;
use App\Models\LicenseModule;
use App\Models\LicenseModuleRequest;
use App\Services\Billing\Fulfillment\EntitlementSync;
use App\Services\Billing\Fulfillment\FulfillmentService;
use App\Services\Billing\Fulfillment\ManualPaymentService;
use App\Services\Billing\Gateways\Processing\RefundSettler;
use App\Services\Billing\Ledger\LedgerService;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Pricing\QuoteItem;
use App\Services\Licensing\EntitlementResolver;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;

beforeEach(function () {
    $this->scenario = new PurchaseScenario;
    $this->sent = PurchaseScenario::captureNotifications();
});

it('turns a successful payment into a fulfilled order, a license, a subscription, an invoice and a ledger entry', function () {
    ['order' => $order, 'payment' => $payment, 'subscription' => $subscription, 'license' => $license] = $this->scenario->purchase();

    expect($order->status)->toBe(OrderStatus::Fulfilled)
        ->and($payment->status)->toBe(PaymentStatus::Succeeded)
        ->and($payment->invoice_id)->not->toBeNull()
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->gateway)->toBe(GatewayKey::Fake)
        ->and($license->source)->toBe(GrantSource::Purchase)
        ->and($license->plan_id)->toBe($this->scenario->plan->id)
        ->and($license->expires_at->isSameDay($subscription->current_period_end->addDays(3)))->toBeTrue()
        ->and($subscription->default_payment_method_id)->not->toBeNull();

    // Fatura ödenmiş; defterde borç = ödeme (bakiye sıfır).
    $invoice = Invoice::query()->findOrFail($payment->invoice_id);
    expect($invoice->status->value)->toBe('paid')
        ->and(app(LedgerService::class)->balance($this->scenario->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000')
        ->and($this->sent->getArrayCopy())->toContain('payment.succeeded');
});

it('fulfils exactly once even when the job runs again', function () {
    ['order' => $order, 'license' => $license] = $this->scenario->purchase();

    app(FulfillmentService::class)->fulfill($order);
    app(FulfillmentService::class)->fulfill($order);

    expect(License::query()->count())->toBe(1)
        ->and($order->customer->subscriptions()->count())->toBe(1)
        ->and(Invoice::query()->where('order_id', $order->id)->count())->toBe(1)
        ->and($license->refresh()->id)->toBe($license->id);
});

it('grants a purchased module through the entitlement resolver and revokes it on a refund with revoke_entitlements', function () {
    ['subscription' => $subscription, 'license' => $license] = $this->scenario->purchase();

    $order = $this->scenario->placeOrder([QuoteItem::module($this->scenario->module->id)], OrderType::AddModule, $subscription);
    $payment = $this->scenario->openPayment($order);
    $this->scenario->succeed($payment, null);

    $grant = LicenseModule::query()->where('license_id', $license->id)->firstOrFail();
    expect($grant->source)->toBe(GrantSource::Purchase)
        ->and($grant->order_item_id ?? $grant->subscription_item_id)->not->toBeNull()
        ->and(app(EntitlementResolver::class)->keysFor($license->refresh()))->toContain('crm');

    $refund = new Refund;
    $refund->forceFill([
        'payment_id' => $payment->id, 'order_id' => $order->id, 'amount' => $payment->amount, 'currency' => $payment->currency,
        'reason' => 'customer_request', 'status' => RefundStatus::Pending, 'revoke_entitlements' => true,
    ])->save();

    app(RefundSettler::class)->settle($payment->refresh(), 'fake_rf_1', $payment->amount, RefundStatus::Succeeded, $refund->public_id);

    expect(app(EntitlementResolver::class)->keysFor($license->refresh()))->not->toContain('crm')
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($order->refresh()->status)->toBe(OrderStatus::Refunded)
        ->and(app(LedgerService::class)->balance($this->scenario->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000')
        ->and($this->sent->getArrayCopy())->toContain('payment.refunded');
});

it('suspends the license of a refunded first purchase and restores it when the dispute is won', function () {
    ['order' => $order, 'payment' => $payment, 'license' => $license] = $this->scenario->purchase();

    app(EntitlementSync::class)->revokeForOrder($order, 'dispute');
    expect($license->refresh()->status)->toBe(LicenseStatus::Suspended);

    app(EntitlementSync::class)->restoreForOrder($order->refresh());
    expect($license->refresh()->status)->toBe(LicenseStatus::Active);
});

it('does not shorten a permanent manual module grant', function () {
    ['subscription' => $subscription, 'license' => $license] = $this->scenario->purchase();
    LicenseModule::factory()->create(['license_id' => $license->id, 'module_id' => $this->scenario->module->id, 'effect' => 'grant', 'expires_at' => null]);

    $order = $this->scenario->placeOrder([QuoteItem::module($this->scenario->module->id)], OrderType::AddModule, $subscription);
    $this->scenario->succeed($this->scenario->openPayment($order), null);

    expect(LicenseModule::query()->where('license_id', $license->id)->count())->toBe(1)
        ->and(LicenseModule::query()->where('license_id', $license->id)->first()->expires_at)->toBeNull();
});

it('links an open module request to the order and grants it once paid', function () {
    ['subscription' => $subscription, 'license' => $license] = $this->scenario->purchase();
    $request = LicenseModuleRequest::factory()->create(['license_id' => $license->id, 'module_id' => $this->scenario->module->id, 'status' => ModuleRequestStatus::Open]);

    $order = $this->scenario->placeOrder([QuoteItem::module($this->scenario->module->id)], OrderType::AddModule, $subscription);
    $this->scenario->succeed($this->scenario->openPayment($order), null);

    expect($request->refresh()->status)->toBe(ModuleRequestStatus::Granted)
        ->and($request->order_id)->toBe($order->id);
});

it('approves a manual bank transfer through the same pipeline and rejects duplicates', function () {
    $order = $this->scenario->placeOrder();

    ['payment' => $payment] = app(ManualPaymentService::class)->approve($order, 'DEKONT-1');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Succeeded)
        ->and($payment->manual_reference)->toBe('DEKONT-1')
        ->and($order->refresh()->status)->toBe(OrderStatus::Fulfilled)
        ->and(License::query()->count())->toBe(1);

    expect(fn () => app(ManualPaymentService::class)->approve($order, 'DEKONT-2'))->toThrow(RuntimeException::class);
});

it('flags a payment for review when the amount does not match and does not advance the order', function () {
    $order = $this->scenario->placeOrder();
    $payment = $this->scenario->openPayment($order);

    $this->scenario->succeed($payment, null, '1.0000');

    expect($payment->refresh()->needs_review)->toBeTrue()
        ->and($payment->review_reason)->toBe('amount_mismatch')
        ->and($payment->status)->toBe(PaymentStatus::Created)
        ->and($order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and(License::query()->count())->toBe(0)
        ->and($this->sent->getArrayCopy())->toContain('payment.mismatch');
});

it('does not revive an expired order when a late payment arrives', function () {
    $order = $this->scenario->placeOrder();
    app(OrderService::class)->expire($order);
    $payment = $this->scenario->openPayment($order);

    $this->scenario->succeed($payment, null);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Succeeded)
        ->and($payment->needs_review)->toBeTrue()
        ->and($payment->review_reason)->toBe('late_payment_on_cancelled_order')
        ->and($order->refresh()->status)->toBe(OrderStatus::Expired)
        ->and(License::query()->count())->toBe(0);
});

it('ignores a repeated success for the same payment', function () {
    $order = $this->scenario->placeOrder();
    $payment = $this->scenario->openPayment($order);

    $this->scenario->succeed($payment, null);
    $this->scenario->succeed($payment->refresh(), null);

    expect(License::query()->count())->toBe(1)
        ->and(app(LedgerService::class)->balance($this->scenario->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000');
});
