<?php

use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Filament\Resources\Billing\Orders\Pages\ListOrders;
use App\Filament\Resources\Billing\Orders\Pages\ViewOrder;
use App\Models\Billing\Invoice;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\User;
use App\Support\Money;
use Livewire\Livewire;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;

beforeEach(function () {
    $this->scenario = new PurchaseScenario;
    PurchaseScenario::captureNotifications();
    $this->actingAs(User::factory()->owner()->create());
    // Parola doğrulama penceresi açık: kritik eylemlerde parola alanı çıkmaz.
    session(['sudo_confirmed_at' => now()->timestamp]);
});

it('creates an order for a customer with server-side pricing and tax', function () {
    Livewire::test(ListOrders::class)
        ->callAction('createOrder', data: [
            'customer_id' => $this->scenario->customer->id,
            'currency' => 'TRY',
            'billing_period' => 'monthly',
            'plan_id' => $this->scenario->plan->id,
            'module_ids' => [$this->scenario->module->id],
        ])
        ->assertHasNoActionErrors();

    $order = Order::query()->sole();

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->source)->toBe(OrderSource::Admin)
        ->and($order->subtotal)->toBe('1200.0000')
        ->and($order->total)->toBe('1440.0000')
        ->and($order->items)->toHaveCount(2);
});

it('shows amounts in the currency and locale format of the order', function () {
    $order = $this->scenario->placeOrder();
    app()->setLocale('tr');

    Livewire::test(ViewOrder::class, ['record' => $order->public_id])
        ->assertSee((new Money('1200.0000', 'TRY'))->format('tr'));
});

it('approves a manual payment through the same pipeline: payment, order, invoice', function () {
    $order = $this->scenario->placeOrder();

    Livewire::test(ViewOrder::class, ['record' => $order->public_id])
        ->callAction('manualPayment', data: ['reference' => 'DEKONT-77'])
        ->assertHasNoActionErrors();

    $payment = Payment::query()->sole();
    $invoice = Invoice::query()->sole();

    expect($order->refresh()->status)->toBe(OrderStatus::Fulfilled)
        ->and($payment->status)->toBe(PaymentStatus::Succeeded)
        ->and($payment->manual_reference)->toBe('DEKONT-77')
        ->and($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->number)->not->toBeNull();
});

it('refuses a duplicate manual payment with a notification and no second payment', function () {
    $order = $this->scenario->placeOrder();

    $component = Livewire::test(ViewOrder::class, ['record' => $order->public_id])
        ->callAction('manualPayment', data: ['reference' => 'DEKONT-1'])
        ->assertHasNoActionErrors();

    $component->callAction('manualPayment', data: ['reference' => 'DEKONT-2'])->assertNotified();

    expect(Payment::query()->count())->toBe(1);
});

it('hides the manual payment action once the order is fulfilled', function () {
    $order = $this->scenario->placeOrder();
    $this->scenario->succeed($this->scenario->openPayment($order));

    Livewire::test(ViewOrder::class, ['record' => $order->refresh()->public_id])
        ->assertActionHidden('manualPayment')
        ->assertActionHidden('cancelOrder');
});

it('requires the password when the sudo window is closed', function () {
    session()->forget('sudo_confirmed_at');
    $order = $this->scenario->placeOrder();

    Livewire::test(ViewOrder::class, ['record' => $order->public_id])
        ->callAction('manualPayment', data: ['reference' => 'DEKONT-9'])
        ->assertHasActionErrors(['sudo_password' => 'required']);

    expect(Payment::query()->count())->toBe(0);
});

it('cancels a pending order with a reason', function () {
    $order = $this->scenario->placeOrder();

    Livewire::test(ViewOrder::class, ['record' => $order->public_id])
        ->callAction('cancelOrder', data: ['reason' => 'Müşteri vazgeçti']);

    expect($order->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->cancel_reason)->toBe('Müşteri vazgeçti');
});

it('does not let viewers create orders or approve payments', function () {
    $this->actingAs(User::factory()->viewer()->create());
    $order = $this->scenario->placeOrder();

    Livewire::test(ListOrders::class)->assertActionHidden('createOrder');
    Livewire::test(ViewOrder::class, ['record' => $order->public_id])
        ->assertActionHidden('manualPayment')
        ->assertActionHidden('cancelOrder');
});

it('lists orders with status filters', function () {
    $pending = $this->scenario->placeOrder();
    $cancelled = Order::factory()->status(OrderStatus::Cancelled)->create();

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$pending, $cancelled])
        ->filterTable('status', [OrderStatus::Pending->value])
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$cancelled]);
});

it('copies a payment link rooted at the configured application address, whatever host the panel is opened on', function () {
    $order = $this->scenario->placeOrder();
    config(['app.url' => 'https://app.example.test']);
    $url = null;

    Livewire::test(ViewOrder::class, ['record' => $order->public_id])
        ->mountAction('payLink')
        ->assertSchemaStateSet(function (array $state) use (&$url): array {
            $url = $state['url'];

            return [];
        });

    expect($url)->toStartWith('https://app.example.test/pay/'.$order->public_id);
    $this->get($url)->assertOk();
});
