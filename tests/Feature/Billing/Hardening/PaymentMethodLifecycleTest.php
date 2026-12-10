<?php

use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\PaymentEvent;
use App\Models\Billing\PaymentMethod;
use App\Models\Billing\Subscription;
use App\Models\Customer;
use App\Services\Billing\Checkout\PaymentSessionOpener;
use App\Services\Billing\Gateways\Data\MethodSnapshot;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Gateways\Processing\PaymentSyncService;
use App\Services\Billing\Portal\PortalSubscriptionService;
use App\Services\Billing\Subscriptions\RenewalService;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    FakeGateway::reset();
    $this->scenario = new PurchaseScenario;
    $this->sent = PurchaseScenario::captureNotifications();
});

/** Fake sağlayıcı webhook'u gönderir (imza gövdeden türetilir). */
function fakeWebhook(array $event)
{
    $body = json_encode($event);

    return test()->call('POST', '/hooks/payments/fake', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FAKE_SIGNATURE' => FakeGateway::sign($body)], $body);
}

it('stores the card chosen at checkout so the first renewal is charged automatically (card -> method -> renewal chain)', function () {
    $order = $this->scenario->placeOrder();

    $session = app(PaymentSessionOpener::class)->open($order);

    // Abonelik satın alımı yinelenen tahsilat doğurur: kart sağlayıcıda saklanması istenir.
    expect(FakeGateway::$lastCheckout->saveMethod)->toBeTrue();

    FakeGateway::settle($session->providerSessionReference, PaymentStatus::Succeeded);
    app(PaymentSyncService::class)->sync($order->payments()->firstOrFail());

    $subscription = Subscription::query()->findOrFail($order->refresh()->subscription_id);
    $method = PaymentMethod::query()->sole();

    expect($subscription->default_payment_method_id)->toBe($method->id)
        ->and($subscription->collection_method)->toBe(CollectionMethod::ChargeAutomatically)
        ->and($method->is_default)->toBeTrue();

    $this->travelTo($subscription->current_period_end->addMinute());
    app(RenewalService::class)->run();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Active)
        ->and(collect(FakeGateway::$calls)->contains(fn (string $call): bool => str_starts_with($call, 'charge:')))->toBeTrue();
});

it('does not ask the provider to store the card for one-time orders', function () {
    $order = $this->scenario->placeOrder(type: OrderType::OneTime);

    app(PaymentSessionOpener::class)->open($order);

    expect(FakeGateway::$lastCheckout->saveMethod)->toBeFalse();
});

it('reuses the customer reference the provider already knows when another card is added', function () {
    $first = $this->scenario->purchase();
    $second = $this->scenario->placeOrder(type: OrderType::AddModule, subscription: $first['subscription']);

    app(PaymentSessionOpener::class)->open($second);

    expect(FakeGateway::$lastCheckout->customerReference)->toBe('fake_customer');
});

it('registers the card from a completed setup session, makes it the default and retries a past-due renewal', function () {
    ['subscription' => $subscription] = $this->scenario->purchase();
    $old = PaymentMethod::query()->sole();

    // Eski kart reddediliyor: yenileme gecikmeye düşer.
    $old->forceFill(['provider_method_ref' => 'fake_fail', 'provider_method_hash' => PaymentMethod::hashFor('fake_fail')])->save();
    $this->travelTo($subscription->current_period_end->addMinute());
    app(RenewalService::class)->run();
    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::PastDue);

    // Müşteri portalda yeni kart ekler; sağlayıcı oturumu tamamlar ve webhook gelir.
    $url = app(PortalSubscriptionService::class)->startPaymentMethodSetup($this->scenario->customer, $subscription, 'https://shop.example/ok', 'https://shop.example/no');
    expect($url)->toBe('https://gateway.invalid/setup');

    FakeGateway::completeSetup('fake_setup', new MethodSnapshot('fake_ok', 'fake_customer', 'visa', '1111', 6, (int) now()->addYears(3)->format('Y')));
    fakeWebhook([
        'id' => 'evt_setup_1', 'type' => 'payment_method.updated', 'session_ref' => 'fake_setup',
        'payload' => ['setup' => ['customer_public_id' => $this->scenario->customer->public_id, 'subscription_public_id' => $subscription->public_id]],
    ])->assertOk();

    $new = PaymentMethod::query()->where('last4', '1111')->sole();
    $subscription->refresh();

    expect($new->is_default)->toBeTrue()
        ->and($old->refresh()->is_default)->toBeFalse()
        ->and($subscription->default_payment_method_id)->toBe($new->id)
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and(PaymentEvent::query()->where('provider_event_id', 'evt_setup_1')->sole()->status->value)->toBe('processed');
});

it('ignores a setup event whose customer is unknown or whose session was not completed', function () {
    // Oturum tamamlanmış ama müşteri bilinmiyor: yalnız müşteri denetimi sınanır (tamamlanmamış oturumdan ayrı).
    FakeGateway::completeSetup('fake_setup', new MethodSnapshot('fake_ok', 'fake_customer', 'visa', '1111', 6, (int) now()->addYears(3)->format('Y')));
    fakeWebhook(['id' => 'evt_setup_2', 'type' => 'payment_method.updated', 'session_ref' => 'fake_setup', 'payload' => ['setup' => ['customer_public_id' => '01UNKNOWNCUSTOMER000000000']]])->assertOk();

    $customer = $this->scenario->customer;
    fakeWebhook(['id' => 'evt_setup_3', 'type' => 'payment_method.updated', 'session_ref' => 'never_completed', 'payload' => ['setup' => ['customer_public_id' => $customer->public_id]]])->assertOk();

    expect(PaymentMethod::query()->count())->toBe(0);
});

it('never attaches a card to a subscription of another customer', function () {
    ['subscription' => $subscription] = $this->scenario->purchase();
    $stranger = Customer::query()->whereKeyNot($this->scenario->customer->id)->first()
        ?? BillingFixtures::customer('TR', '2222222222', 'Yabancı A.Ş.');

    FakeGateway::completeSetup('fake_setup', new MethodSnapshot('fake_ok', 'fake_customer_2', 'visa', '9999', 1, (int) now()->addYears(3)->format('Y')));
    fakeWebhook([
        'id' => 'evt_setup_4', 'type' => 'payment_method.updated', 'session_ref' => 'fake_setup',
        'payload' => ['setup' => ['customer_public_id' => $stranger->public_id, 'subscription_public_id' => $subscription->public_id]],
    ])->assertOk();

    expect($subscription->refresh()->default_payment_method_id)->not->toBe(PaymentMethod::query()->where('last4', '9999')->value('id'));
});
