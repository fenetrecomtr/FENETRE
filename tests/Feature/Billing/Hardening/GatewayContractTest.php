<?php

use App\Enums\Billing\OrderType;
use App\Enums\Billing\TaxIdType;
use App\Models\Billing\Order;
use App\Services\Billing\Checkout\PaymentSessionOpener;
use App\Services\Billing\Gateways\Data\BuyerDetails;
use App\Services\Billing\Gateways\Data\ChargeRequest;
use App\Services\Billing\Gateways\Data\CheckoutItem;
use App\Services\Billing\Gateways\Data\CheckoutRequest;
use App\Services\Billing\Gateways\Data\RefundRequest;
use App\Services\Billing\Gateways\Data\SetupRequest;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\InvalidWebhookSignature;
use App\Services\Billing\Gateways\IyzicoGateway;
use App\Services\Billing\Gateways\StripeGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;

/*
| Sağlayıcı sözleşme testleri: canlı iyzico/Stripe çağrısı yapılmaz; sürücülerin sağlayıcı dokümanından varsaydığı istek
| biçimi ve yanıt eşlemesi `Http::fake` ile sabitlenir. Canlı sandbox doğrulaması `docs`/belge notundaki kontrol listesiyle yapılır.
*/
beforeEach(function () {
    config([
        'billing.gateway_routes' => ['stripe' => ['EUR', 'USD'], 'iyzico' => ['TRY']],
        'billing.gateways.stripe.secret_key' => 'sk_test_example',
        'billing.gateways.stripe.webhook_secret' => 'whsec_test',
        'billing.gateways.iyzico.api_key' => 'api-example',
        'billing.gateways.iyzico.secret_key' => 'secret-example',
        'billing.gateways.iyzico.base_url' => 'https://sandbox.iyzico.example',
        'billing.gateways.iyzico.server_ip' => '203.0.113.7',
    ]);
    Http::preventStrayRequests();
});

/** @return array<string, mixed> */
function iyzicoBody(Request $request): array
{
    return (array) json_decode($request->body(), true);
}

function buyer(array $overrides = []): BuyerDetails
{
    return new BuyerDetails(...array_merge([
        'id' => 'cust-1', 'name' => 'Ada', 'surname' => 'Lovelace', 'email' => 'ada@example.test', 'identityNumber' => '10000000146',
        'phone' => '+905550000000', 'address' => 'Örnek Mah. 1', 'city' => 'İstanbul', 'countryCode' => 'TR', 'postalCode' => '34000', 'ip' => '198.51.100.9',
    ], $overrides));
}

function checkoutRequest(array $extra = []): CheckoutRequest
{
    return new CheckoutRequest('01PAYMENTPUBLICID0000000', '1200.0000', 'TRY', 'a@example.com', 'tr', 'https://shop.example/ok', 'https://shop.example/no', [new CheckoutItem('Plan', '1200.0000')], ...$extra);
}

it('sends the real buyer from the order snapshot to iyzico instead of placeholders', function () {
    Http::fake(['sandbox.iyzico.example/*' => Http::response(['status' => 'success', 'token' => 't', 'paymentPageUrl' => 'https://pay.example/t'])]);

    app(IyzicoGateway::class)->createCheckout(checkoutRequest(['buyer' => buyer()]));

    Http::assertSent(function (Request $request): bool {
        $buyer = iyzicoBody($request)['buyer'];

        return $buyer['name'] === 'Ada' && $buyer['surname'] === 'Lovelace' && $buyer['identityNumber'] === '10000000146'
            && $buyer['ip'] === '198.51.100.9' && $buyer['city'] === 'İstanbul' && $buyer['country'] === Locale::getDisplayRegion('-TR', 'en')
            && $buyer['registrationAddress'] === 'Örnek Mah. 1' && $buyer['zipCode'] === '34000' && $buyer['gsmNumber'] === '+905550000000'
            && ! str_contains($request->body(), '127.0.0.1');
    });
});

it('uses the documented, configurable fallback identity number only when the buyer has no national id', function () {
    config(['billing.gateways.iyzico.fallback_identity_number' => '22222222222']);
    Http::fake(['sandbox.iyzico.example/*' => Http::response(['status' => 'success', 'token' => 't', 'paymentPageUrl' => 'https://pay.example/t'])]);

    app(IyzicoGateway::class)->createCheckout(checkoutRequest(['buyer' => buyer(['identityNumber' => null])]));

    Http::assertSent(fn (Request $request): bool => iyzicoBody($request)['buyer']['identityNumber'] === '22222222222');
});

it('derives the buyer from a placed order: national id only for individuals, name split, order ip', function () {
    $scenario = new PurchaseScenario;
    $order = $scenario->placeOrder();
    $order->forceFill(['bill_name' => 'Ada Byron Lovelace', 'bill_tax_id_type' => TaxIdType::TrTckn, 'bill_tax_id' => '10000000146', 'ip' => '198.51.100.9'])->saveQuietly();

    $buyer = BuyerDetails::fromOrder($order->refresh());

    expect($buyer->name)->toBe('Ada Byron')->and($buyer->surname)->toBe('Lovelace')->and($buyer->identityNumber)->toBe('10000000146')->and($buyer->ip)->toBe('198.51.100.9');

    $order->forceFill(['bill_tax_id_type' => TaxIdType::TrVkn])->saveQuietly();
    expect(BuyerDetails::fromOrder($order->refresh())->identityNumber)->toBeNull();
});

it('passes the saved card user to the iyzico checkout form only when card saving is requested', function () {
    Http::fake(['sandbox.iyzico.example/*' => Http::response(['status' => 'success', 'token' => 't', 'paymentPageUrl' => 'https://pay.example/t'])]);
    $gateway = app(IyzicoGateway::class);

    $gateway->createCheckout(checkoutRequest(['saveMethod' => true, 'customerReference' => 'card-user-1']));
    $gateway->createCheckout(checkoutRequest(['saveMethod' => false, 'customerReference' => 'card-user-1']));

    $bodies = Http::recorded()->map(fn (array $pair): array => iyzicoBody($pair[0]))->values();
    expect($bodies[0]['cardUserKey'])->toBe('card-user-1')->and($bodies[1])->not->toHaveKey('cardUserKey');
});

it('refunds through iyzico with the configured server ip', function () {
    Http::fake(['sandbox.iyzico.example/*' => Http::response(['status' => 'success', 'hostReference' => 'host-1'])]);

    $snapshot = app(IyzicoGateway::class)->refund(new RefundRequest('01REFUNDPUBLICID00000000', '9001', '100.0000', 'TRY', 'customer_request'));

    expect($snapshot->status->value)->toBe('succeeded');
    Http::assertSent(fn (Request $request): bool => iyzicoBody($request)['ip'] === '203.0.113.7');
});

it('does not charge a stored iyzico card twice when a previous attempt already succeeded', function () {
    Http::fake(['sandbox.iyzico.example/payment/detail' => Http::response(['status' => 'success', 'paymentStatus' => 'SUCCESS', 'paymentId' => '777', 'price' => '1200.0', 'paidPrice' => '1200.0', 'currency' => 'TRY'])]);

    $snapshot = app(IyzicoGateway::class)->chargeStoredMethod(new ChargeRequest('01PAYMENTPUBLICID0000000', '1200.0000', 'TRY', 'card-token', 'card-user', 'Renewal'));

    expect($snapshot->status->value)->toBe('succeeded')->and($snapshot->providerPaymentReference)->toBe('777');
    Http::assertSentCount(1);
    Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/payment/auth'));
});

it('charges a stored iyzico card when no earlier attempt exists for the payment', function () {
    Http::fake([
        'sandbox.iyzico.example/payment/detail' => Http::response(['status' => 'failure', 'errorCode' => '5001', 'errorMessage' => 'not found']),
        'sandbox.iyzico.example/payment/auth' => Http::response(['status' => 'success', 'paymentStatus' => 'SUCCESS', 'paymentId' => '778', 'price' => '1200.0', 'paidPrice' => '1200.0', 'currency' => 'TRY']),
    ]);

    $snapshot = app(IyzicoGateway::class)->chargeStoredMethod(new ChargeRequest('01PAYMENTPUBLICID0000000', '1200.0000', 'TRY', 'card-token', 'card-user', 'Renewal', buyer: buyer()));

    expect($snapshot->status->value)->toBe('succeeded');
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/payment/auth') && iyzicoBody($request)['buyer']['name'] === 'Ada' && iyzicoBody($request)['paymentCard']['cardToken'] === 'card-token');
});

/** iyzico webhook'u: imza alan sırası `secret + tür + paymentId + token + paymentConversationId + status`. */
function iyzicoWebhook(array $event, ?string $signature = null): HttpRequest
{
    $message = 'secret-example'.$event['iyziEventType'].$event['paymentId'].($event['token'] ?? '').$event['paymentConversationId'].$event['status'];
    $signature ??= hash_hmac('sha256', $message, 'secret-example');

    return HttpRequest::create('/hooks/payments/iyzico', 'POST', [], [], [], ['HTTP_X_IYZ_SIGNATURE_V3' => $signature, 'CONTENT_TYPE' => 'application/json'], json_encode($event));
}

it('verifies the iyzico webhook signature in the documented field order', function () {
    $event = ['iyziEventType' => 'CHECKOUT_FORM_AUTH', 'iyziEventTime' => time() * 1000, 'iyziReferenceCode' => 'ref-1', 'paymentId' => '9001', 'token' => 'tok-1', 'paymentConversationId' => 'conv-1', 'status' => 'SUCCESS'];

    $verified = app(IyzicoGateway::class)->verifyWebhook(iyzicoWebhook($event));

    expect($verified->providerEventId)->toBe('ref-1')->and($verified->providerSessionReference)->toBe('tok-1');
    expect(fn () => app(IyzicoGateway::class)->verifyWebhook(iyzicoWebhook($event, str_repeat('a', 64))))->toThrow(InvalidWebhookSignature::class);
});

it('rejects a correctly signed iyzico webhook outside the replay window', function () {
    $event = ['iyziEventType' => 'CHECKOUT_FORM_AUTH', 'iyziEventTime' => (time() - 200000) * 1000, 'iyziReferenceCode' => 'ref-old', 'paymentId' => '9001', 'token' => 'tok-1', 'paymentConversationId' => 'conv-1', 'status' => 'SUCCESS'];

    expect(fn () => app(IyzicoGateway::class)->verifyWebhook(iyzicoWebhook($event)))->toThrow(InvalidWebhookSignature::class, 'tolerans');
});

it('reports that iyzico has no separate card-setup session', function () {
    expect(fn () => app(IyzicoGateway::class)->createMethodSetup(new SetupRequest('a@example.com', 'tr', 'https://shop.example/ok', 'https://shop.example/no')))->toThrow(GatewayRejected::class)
        ->and(fn () => app(IyzicoGateway::class)->retrieveMethodSetup('anything'))->toThrow(GatewayRejected::class);
});

it('creates a Stripe session for a saved card under the existing Stripe customer instead of a new one', function () {
    Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_1', 'url' => 'https://pay.example/cs_1'])]);

    app(StripeGateway::class)->createCheckout(new CheckoutRequest('01PAYMENTPUBLICID0000000', '30.0000', 'EUR', 'a@example.com', 'en', 'https://shop.example/ok', 'https://shop.example/no', [new CheckoutItem('Plan', '30.0000')], saveMethod: true, customerReference: 'cus_9'));
    app(StripeGateway::class)->createCheckout(new CheckoutRequest('01PAYMENTPUBLICID0000001', '30.0000', 'EUR', 'a@example.com', 'en', 'https://shop.example/ok', 'https://shop.example/no', [new CheckoutItem('Plan', '30.0000')], saveMethod: true));

    $forms = Http::recorded()->map(fn (array $pair): array => $pair[0]->data())->values();

    expect($forms[0]['customer'])->toBe('cus_9')->and($forms[0])->not->toHaveKeys(['customer_email', 'customer_creation'])
        ->and($forms[0]['payment_intent_data']['setup_future_usage'])->toBe('off_session')
        ->and($forms[1]['customer_creation'])->toBe('always')->and($forms[1]['customer_email'])->toBe('a@example.com');
});

it('opens a Stripe card-setup session in the subscription currency and reads the stored card back', function () {
    Http::fake([
        'api.stripe.com/v1/checkout/sessions/cs_setup_1*' => Http::response([
            'id' => 'cs_setup_1', 'customer' => 'cus_9',
            'setup_intent' => ['status' => 'succeeded', 'payment_method' => ['id' => 'pm_9', 'card' => ['brand' => 'visa', 'last4' => '4242', 'exp_month' => 5, 'exp_year' => 2031]]],
        ]),
        'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_setup_1', 'url' => 'https://pay.example/setup']),
    ]);
    $gateway = app(StripeGateway::class);

    $gateway->createMethodSetup(new SetupRequest('a@example.com', 'en', 'https://shop.example/ok', 'https://shop.example/no', null, ['currency' => 'USD', 'customer_public_id' => 'c1']));
    $method = $gateway->retrieveMethodSetup('cs_setup_1');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->data()['currency'] === 'usd');
    expect($method->methodReference)->toBe('pm_9')->and($method->customerReference)->toBe('cus_9')->and($method->last4)->toBe('4242')->and($method->expYear)->toBe(2031);
});

it('refuses an unfinished Stripe card-setup session', function () {
    Http::fake(['api.stripe.com/v1/checkout/sessions/*' => Http::response(['id' => 'cs_setup_2', 'setup_intent' => ['status' => 'requires_payment_method', 'payment_method' => null]])]);

    expect(fn () => app(StripeGateway::class)->retrieveMethodSetup('cs_setup_2'))->toThrow(GatewayRejected::class);
});

it('normalizes a completed Stripe setup session into a method event carrying the request metadata', function () {
    $body = json_encode(['id' => 'evt_s', 'type' => 'checkout.session.completed', 'created' => time(), 'data' => ['object' => [
        'id' => 'cs_setup_1', 'mode' => 'setup', 'metadata' => ['customer_public_id' => 'c1', 'subscription_public_id' => 's1'],
    ]]]);
    $at = time();
    $request = HttpRequest::create('/hooks/payments/stripe', 'POST', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.$at.',v1='.hash_hmac('sha256', $at.'.'.$body, 'whsec_test'), 'CONTENT_TYPE' => 'application/json'], $body);

    $verified = app(StripeGateway::class)->verifyWebhook($request);

    expect($verified->eventType?->value)->toBe('payment_method.updated')
        ->and($verified->providerSessionReference)->toBe('cs_setup_1')
        ->and($verified->payload['setup'])->toBe(['customer_public_id' => 'c1', 'subscription_public_id' => 's1']);
});

it('saves the card for every recurring order type but never for one-time or manual orders', function (OrderType $type) {
    $opener = app(PaymentSessionOpener::class);
    $shouldSave = new ReflectionMethod($opener, 'shouldSaveMethod');

    expect($shouldSave->invoke($opener, (new Order)->forceFill(['type' => $type])))->toBe(! in_array($type, [OrderType::OneTime, OrderType::Manual], true));
})->with(OrderType::cases());
