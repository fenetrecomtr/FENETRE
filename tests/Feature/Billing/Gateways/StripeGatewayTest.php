<?php

use App\Enums\Billing\PaymentStatus;
use App\Services\Billing\Gateways\Data\ChargeRequest;
use App\Services\Billing\Gateways\Data\CheckoutItem;
use App\Services\Billing\Gateways\Data\CheckoutRequest;
use App\Services\Billing\Gateways\Data\RefundRequest;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\StripeGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'billing.gateway_routes' => ['stripe' => ['TRY', 'EUR']],
        'billing.gateways.stripe.secret_key' => 'sk_test_example',
        'billing.gateways.stripe.webhook_secret' => 'whsec_test',
    ]);
    Http::preventStrayRequests();
    $this->gateway = app(StripeGateway::class);
});

it('creates a hosted checkout session with minor-unit amounts and the payment id as idempotency key', function () {
    Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_1', 'url' => 'https://pay.example/cs_1', 'expires_at' => time() + 3600])]);

    $session = $this->gateway->createCheckout(new CheckoutRequest(
        '01PAYMENTPUBLICID0000000', '1200.0000', 'TRY', 'a@example.com', 'tr', 'https://shop.example/ok', 'https://shop.example/no',
        [new CheckoutItem('Plan', '1000.0000'), new CheckoutItem('KDV', '200.0000')], saveMethod: true,
    ));

    expect($session->url)->toBe('https://pay.example/cs_1')->and($session->providerSessionReference)->toBe('cs_1');

    Http::assertSent(function (Request $request): bool {
        $body = $request->data();

        return $request->hasHeader('Idempotency-Key', '01PAYMENTPUBLICID0000000')
            && $request->hasHeader('Authorization')
            && (int) $body['line_items'][0]['price_data']['unit_amount'] === 100000
            && $body['client_reference_id'] === '01PAYMENTPUBLICID0000000'
            && $body['payment_intent_data']['setup_future_usage'] === 'off_session'
            && ! str_contains(json_encode($body), 'card[number]');
    });
});

it('maps a stored-method charge: success, card decline and 3-D Secure requirement', function () {
    $charge = new ChargeRequest('01PAYMENTPUBLICID0000000', '1200.0000', 'TRY', 'pm_1', 'cus_1', 'Yenileme', ['case' => '0']);

    $intent = fn (string $id, string $status): array => ['id' => $id, 'status' => $status, 'amount' => 120000, 'currency' => 'try', 'created' => time()];
    $answers = [
        $intent('pi_1', 'succeeded') + ['latest_charge' => ['payment_method_details' => ['card' => ['brand' => 'visa', 'last4' => '4242']]]],
        ['error' => ['type' => 'card_error', 'code' => 'card_declined', 'decline_code' => 'insufficient_funds', 'message' => 'declined', 'payment_intent' => $intent('pi_2', 'requires_payment_method')]],
        ['error' => ['type' => 'card_error', 'code' => 'authentication_required', 'message' => 'auth', 'payment_intent' => $intent('pi_3', 'requires_action')]],
    ];
    Http::fake(function (Request $request) use ($answers) {
        $answer = $answers[(int) $request['metadata']['case']];

        return Http::response($answer, isset($answer['error']) ? 402 : 200);
    });

    $ok = $this->gateway->chargeStoredMethod($charge);
    $declined = $this->gateway->chargeStoredMethod(new ChargeRequest('01PAYMENTPUBLICID0000001', '1200.0000', 'TRY', 'pm_1', 'cus_1', 'Yenileme', ['case' => '1']));
    $action = $this->gateway->chargeStoredMethod(new ChargeRequest('01PAYMENTPUBLICID0000002', '1200.0000', 'TRY', 'pm_1', 'cus_1', 'Yenileme', ['case' => '2']));

    expect($ok->status)->toBe(PaymentStatus::Succeeded)->and($ok->amount)->toBe('1200.0000')->and($ok->cardLast4)->toBe('4242')
        ->and($declined->status)->toBe(PaymentStatus::Failed)->and($declined->failureCode)->not->toBeNull()
        ->and($action->status)->toBe(PaymentStatus::RequiresAction);
});

it('treats a provider outage as retryable', function () {
    $refund = new RefundRequest('01REFUNDPUBLICID00000000', 'pi_1', '100.0000', 'TRY');

    Http::fake(['api.stripe.com/v1/refunds' => Http::response([], 503)]);
    expect(fn () => $this->gateway->refund($refund))->toThrow(GatewayUnavailable::class);
});

it('treats a provider rejection as final', function () {
    $refund = new RefundRequest('01REFUNDPUBLICID00000000', 'pi_1', '100.0000', 'TRY');

    Http::fake(['api.stripe.com/v1/refunds' => Http::response(['error' => ['message' => 'bad']], 400)]);
    expect(fn () => $this->gateway->refund($refund))->toThrow(GatewayRejected::class);
});

it('issues a refund keyed by the refund public id', function () {
    Http::fake(['api.stripe.com/v1/refunds' => Http::response(['id' => 're_1', 'status' => 'succeeded', 'amount' => 10000, 'currency' => 'try', 'payment_intent' => 'pi_1'])]);

    $snapshot = $this->gateway->refund(new RefundRequest('01REFUNDPUBLICID00000000', 'pi_1', '100.0000', 'TRY', 'requested_by_customer'));

    expect($snapshot->providerRefundReference)->toBe('re_1')->and($snapshot->amount)->toBe('100.0000');
    Http::assertSent(fn (Request $r) => $r->hasHeader('Idempotency-Key', '01REFUNDPUBLICID00000000') && (int) $r['amount'] === 10000);
});
