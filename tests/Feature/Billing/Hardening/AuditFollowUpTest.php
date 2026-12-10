<?php

use App\Enums\Billing\PaymentStatus;
use App\Enums\BillingPeriod;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Services\Billing\Checkout\CheckoutPreviewer;
use App\Services\Billing\Fulfillment\BillingNotifier;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\Processing\PaymentProcessor;
use App\Services\Billing\Invoicing\InvoiceService;
use App\Services\Billing\Ledger\ReconcileResult;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Pricing\QuoteItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\Billing\CheckoutHelpers;

/*
| Denetim izleme regresyonları: ödeme akışlarında tek kilit sırası (sipariş -> ödeme), AB KDV doğrulama önbelleği,
| zamanlanmış defter uzlaştırması ve sapma bildirimi.
*/

beforeEach(function () {
    config([
        'billing.oss.enabled' => false,
        'billing.seller_country' => 'TR',
        'billing.gateway_routes' => ['fake' => ['TRY', 'EUR', 'USD']],
    ]);
    FakeGateway::reset();
    PurchaseScenario::captureNotifications();
});

it('locks the order row before the payment row when applying a provider result', function () {
    BillingFixtures::taxRate('TR', '20.0000');
    BillingFixtures::plan('pro')->forceFill(['is_purchasable' => true])->save();
    test()->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro'))->assertStatus(303);
    $order = Order::query()->latest('id')->firstOrFail();
    $session = CheckoutHelpers::sessionOf($order);
    $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();

    FakeGateway::settle($session, PaymentStatus::Succeeded);
    $snapshot = app(GatewayRouter::class)->forKey($payment->gateway)->retrievePayment($session);

    $locked = [];
    DB::listen(function ($query) use (&$locked, $order, $payment): void {
        if (! str_contains(strtolower($query->sql), 'for update')) {
            return;
        }

        foreach ([$order->getTable() => 'order', $payment->getTable() => 'payment'] as $table => $name) {
            if (str_contains($query->sql, '`'.$table.'`')) {
                $locked[] = $name;
            }
        }
    });

    app(PaymentProcessor::class)->apply($payment, $snapshot);

    $firstOrder = array_search('order', $locked, true);
    $firstPayment = array_search('payment', $locked, true);

    expect($firstOrder)->not->toBeFalse()
        ->and($firstPayment)->not->toBeFalse()
        ->and($firstOrder)->toBeLessThan($firstPayment);
});

it('asks the tax authority service once for the same VAT number and caches the definite answer', function () {
    Http::fake(['*' => Http::response(['isValid' => true, 'userError' => 'VALID'])]);
    $previewer = app(CheckoutPreviewer::class);

    $first = $previewer->verifyTaxId('DE', 'DE123456789');
    $second = $previewer->verifyTaxId('DE', 'DE123456789');

    expect($first->isValid())->toBeTrue()
        ->and($second->isValid())->toBeTrue();
    Http::assertSentCount(1);
});

it('does not cache an unavailable verification so the next request asks again', function () {
    Http::fake(['*' => Http::response([], 503)]);
    $previewer = app(CheckoutPreviewer::class);

    $previewer->verifyTaxId('DE', 'DE123456789');
    $previewer->verifyTaxId('DE', 'DE123456789');

    Http::assertSentCount(2);
});

it('notifies administrators when the nightly ledger reconciliation finds a drift', function () {
    BillingFixtures::taxRate('TR', '20.0000');
    $plan = BillingFixtures::plan();
    $customer = BillingFixtures::customer('TR', '1234567890');
    $orders = app(OrderService::class);
    $order = $orders->place(new PlaceOrderRequest($customer, 'TRY', BillingPeriod::Monthly, [QuoteItem::plan($plan->id)]));
    app(InvoiceService::class)->issueForOrder($orders->markPaid($order));

    // Dengeli defterde bildirim yok.
    $this->mock(BillingNotifier::class)->shouldReceive('ledgerDrift')->never();
    $this->artisan('billing:reconcile-ledger')->assertSuccessful();

    // Defterde karşılığı olmayan bir tahsilat belgesi sapma doğurur; sapma bildirilir, otomatik düzeltme yapılmaz.
    Payment::factory()->succeeded()->create(['order_id' => $order->id, 'customer_id' => $customer->id, 'amount' => '1200.0000']);
    $this->mock(BillingNotifier::class)->shouldReceive('ledgerDrift')->once()
        ->withArgs(fn ($notified, string $currency, ReconcileResult $result): bool => $notified->is($customer) && $currency === 'TRY' && ! $result->isBalanced());

    $this->artisan('billing:reconcile-ledger')->assertSuccessful();
});
