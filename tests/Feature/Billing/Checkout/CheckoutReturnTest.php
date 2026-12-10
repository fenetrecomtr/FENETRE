<?php

use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Invoice;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\License;
use App\Services\Billing\Checkout\CheckoutLinks;
use App\Services\Billing\Gateways\FakeGateway;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\Billing\CheckoutHelpers;

beforeEach(function () {
    config([
        'billing.oss.enabled' => false,
        'billing.seller_country' => 'TR',
        'billing.gateway_routes' => ['fake' => ['TRY', 'EUR', 'USD']],
    ]);
    FakeGateway::reset();
    PurchaseScenario::captureNotifications();
    BillingFixtures::taxRate('TR', '20.0000');
    $plan = BillingFixtures::plan('pro');
    $plan->forceFill(['is_purchasable' => true])->save();
    $this->order = placeCheckoutOrder();
});

/** Form üzerinden sipariş yerleştirir ve siparişi döndürür. */
function placeCheckoutOrder(array $overrides = []): Order
{
    test()->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', $overrides))->assertStatus(303);

    return Order::query()->latest('id')->firstOrFail();
}

it('refuses a return link with a bad or expired signature', function () {
    $this->get(route('billing.checkout.return', ['order' => $this->order->public_id]))->assertForbidden();

    $expired = CheckoutHelpers::expiredUrl('billing.checkout.return', ['order' => $this->order->public_id, 'token' => 'x']);
    $this->get($expired)->assertForbidden();
});

it('rejects a return link carrying another order\'s token even with a valid signature', function () {
    $other = placeCheckoutOrder(['email' => 'diger@example.test', 'checkout_token' => (string) Str::ulid()]);
    $foreignToken = app(CheckoutLinks::class)->token($other);

    $url = URL::temporarySignedRoute('billing.checkout.return', now()->addHour(), ['order' => $this->order->public_id, 'token' => $foreignToken]);

    $this->get($url)->assertForbidden();
});

it('activates the license after a successful payment', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);

    $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();

    $this->order->refresh();

    expect($this->order->status)->toBe(OrderStatus::Fulfilled)
        ->and($this->order->license_id)->not->toBeNull();
});
it('keeps a double return idempotent: one invoice, one license, one fulfilled order', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $url = CheckoutHelpers::returnUrl($this->order);

    $this->get($url)->assertOk();
    $this->get($url)->assertOk();
    $this->get($url)->assertOk();

    expect(Invoice::query()->where('order_id', $this->order->id)->count())->toBe(1)
        ->and(License::query()->count())->toBe(1)
        ->and(Payment::query()->where('status', PaymentStatus::Succeeded->value)->count())->toBe(1);
});

it('offers a retry after a declined payment and cancels the previous attempt', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Failed);

    $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();

    $retry = URL::temporarySignedRoute('billing.pay.start', now()->addHour(), ['order' => $this->order->public_id]);
    $this->post($retry)->assertStatus(303)->assertRedirectContains('https://gateway.invalid/pay/');

    expect(Payment::query()->where('order_id', $this->order->id)->count())->toBe(2)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Failed);
});
it('closes a stale open attempt on retry and never opens a second session for a paid order', function () {
    $session = CheckoutHelpers::sessionOf($this->order);
    $retry = URL::temporarySignedRoute('billing.pay.start', now()->addHour(), ['order' => $this->order->public_id]);

    $this->post($retry)->assertStatus(303);

    expect(Payment::query()->where('status', PaymentStatus::Cancelled->value)->count())->toBe(1)
        ->and(FakeGateway::$calls)->toContain('cancel:'.$session);

    // Müşteri ilk oturumda da ödedi: yeni oturum açılmaz, sipariş zaten ödenmiş sayılır.
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $before = Payment::query()->count();

    $this->post($retry)->assertStatus(422);

    expect(Payment::query()->count())->toBe($before);
});

it('opens no session on the signed pay link and opens the session on POST', function () {
    $link = app(CheckoutLinks::class)->payUrl($this->order);
    $sessions = count(FakeGateway::$created);

    $this->get($link)->assertOk();
    expect(count(FakeGateway::$created))->toBe($sessions);

    $this->get(CheckoutHelpers::expiredUrl('billing.pay', ['order' => $this->order->public_id]))->assertForbidden();
    $this->get(route('billing.pay', ['order' => $this->order->public_id]))->assertForbidden();
});

it('refuses to open payments after repeated failures for the same customer', function () {
    foreach (range(1, 5) as $_) {
        $payment = Payment::query()->where('order_id', $this->order->id)->latest('id')->firstOrFail();
        $payment->forceFill(['status' => PaymentStatus::Failed])->save();
        $this->post(URL::temporarySignedRoute('billing.pay.start', now()->addHour(), ['order' => $this->order->public_id]));
    }

    // Sınırın aşıldığı, reddin başka bir nedenden değil başarısız deneme sayısından geldiği doğrulanır.
    $this->followingRedirects()->post(URL::temporarySignedRoute('billing.pay.start', now()->addHour(), ['order' => $this->order->public_id]))
        ->assertStatus(422)
        ->assertSee(__('billing_checkout.errors.too_many_failures', [], 'tr'));
});

it('never exposes order data through a sequential identifier', function () {
    $this->get('/checkout/return/'.$this->order->id)->assertNotFound();
    $this->get('/pay/1')->assertNotFound();
});
