<?php

use App\Enums\Billing\CancelReason;
use App\Enums\Billing\DisputeStatus;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentEventStatus;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\LedgerEntry;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentDispute;
use App\Models\Billing\PaymentEvent;
use App\Models\Billing\Refund;
use App\Models\Billing\Subscription;
use App\Models\License;
use App\Services\Billing\Gateways\Processing\PaymentRecorder;
use App\Services\Billing\Ledger\LedgerService;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;

beforeEach(function () {
    $this->scenario = new PurchaseScenario;
    PurchaseScenario::captureNotifications();
    config([
        'billing.gateway_routes' => ['stripe' => ['TRY', 'EUR'], 'iyzico' => ['TRY'], 'fake' => ['USD']],
        'billing.gateways.stripe.secret_key' => 'sk_test_example',
        'billing.gateways.stripe.webhook_secret' => 'whsec_old,whsec_test',
        'billing.gateways.iyzico.api_key' => 'api-example',
        'billing.gateways.iyzico.secret_key' => 'secret-example',
        'billing.live_mode' => false,
    ]);
    Http::preventStrayRequests();
    $this->order = $this->scenario->placeOrder();
    $this->payment = app(PaymentRecorder::class)->open($this->order, PaymentKind::Checkout, GatewayKey::Stripe);
    $this->payment->forceFill(['provider_session_ref' => 'cs_test_1'])->save();
});

/** Stripe imzalı webhook isteği gönderir. */
function stripeWebhook(array $event, ?string $secret = 'whsec_test', ?int $at = null, bool $sign = true)
{
    $body = json_encode($event);
    $at ??= time();
    $server = ['CONTENT_TYPE' => 'application/json'];

    if ($sign) {
        $server['HTTP_STRIPE_SIGNATURE'] = 't='.$at.',v1='.hash_hmac('sha256', $at.'.'.$body, (string) $secret);
    }

    return test()->call('POST', '/hooks/payments/stripe', [], [], [], $server, $body);
}

function stripeSucceeded(string $eventId = 'evt_1', string $publicId = ''): array
{
    return [
        'id' => $eventId, 'type' => 'checkout.session.completed', 'created' => time(),
        'data' => ['object' => ['id' => 'cs_test_1', 'mode' => 'payment', 'payment_status' => 'paid', 'payment_intent' => 'pi_1', 'client_reference_id' => $publicId ?: test()->payment->public_id, 'metadata' => []]],
    ];
}

/** Stripe'tan yeniden okunan oturum yanıtı (tutar küçük birimde). */
function fakeStripeSession(int $minorAmount = 120000, string $currency = 'try', string $intentStatus = 'succeeded'): void
{
    Http::fake([
        'api.stripe.com/v1/checkout/sessions/cs_test_1*' => Http::response([
            'id' => 'cs_test_1', 'status' => 'complete', 'payment_status' => 'paid', 'amount_total' => $minorAmount, 'currency' => $currency,
            'payment_intent' => [
                'id' => 'pi_1', 'status' => $intentStatus, 'amount' => $minorAmount, 'currency' => $currency, 'created' => time(),
                'latest_charge' => ['created' => time(), 'payment_method_details' => ['card' => ['brand' => 'visa', 'last4' => '4242', 'exp_month' => 12, 'exp_year' => 2030, 'three_d_secure' => ['version' => '2']]]],
            ],
        ]),
    ]);
}

it('rejects a forged signature, a missing signature and a stale timestamp without writing anything', function () {
    fakeStripeSession();

    stripeWebhook(stripeSucceeded(), 'whsec_wrong')->assertStatus(400);
    stripeWebhook(stripeSucceeded(), sign: false)->assertStatus(400);
    stripeWebhook(stripeSucceeded(), at: time() - 3600)->assertStatus(400);

    expect(PaymentEvent::query()->count())->toBe(0)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Created)
        ->and(License::query()->count())->toBe(0);
});

it('processes a valid webhook: payment succeeds, order is fulfilled, entitlement is granted', function () {
    fakeStripeSession();

    stripeWebhook(stripeSucceeded())->assertOk()->assertJson(['status' => 'accepted']);

    $event = PaymentEvent::query()->sole();
    expect($event->status)->toBe(PaymentEventStatus::Processed)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Succeeded)
        ->and($this->payment->card_last4)->toBe('4242')
        ->and($this->payment->provider_payment_ref)->toBe('pi_1')
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Fulfilled)
        ->and(License::query()->count())->toBe(1);
});

it('accepts the secret that is being rotated out (comma separated secrets)', function () {
    fakeStripeSession();

    stripeWebhook(stripeSucceeded(), 'whsec_old')->assertOk();
});

it('ignores the second delivery of the same event: one event row, one effect', function () {
    fakeStripeSession();

    stripeWebhook(stripeSucceeded('evt_dup'))->assertOk()->assertJson(['status' => 'accepted']);
    stripeWebhook(stripeSucceeded('evt_dup'))->assertOk()->assertJson(['status' => 'duplicate']);

    expect(PaymentEvent::query()->count())->toBe(1)
        ->and(License::query()->count())->toBe(1)
        ->and(app(LedgerService::class)->balance($this->scenario->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000');
});

it('fulfils once when the same payment succeeds through two different events', function () {
    fakeStripeSession();

    stripeWebhook(stripeSucceeded('evt_a'))->assertOk();
    stripeWebhook(['id' => 'evt_b', 'type' => 'payment_intent.succeeded', 'created' => time(), 'data' => ['object' => ['id' => 'pi_1', 'metadata' => ['payment_public_id' => $this->payment->public_id]]]])->assertOk();

    expect(PaymentEvent::query()->count())->toBe(2)
        ->and(PaymentEvent::query()->where('status', PaymentEventStatus::Processed->value)->count())->toBe(2)
        ->and(License::query()->count())->toBe(1)
        ->and(Payment::query()->where('status', PaymentStatus::Succeeded->value)->count())->toBe(1)
        ->and(LedgerEntry::query()->where('entry_type', 'payment')->count())->toBe(1);
});

it('does not trust the event body: an amount that differs from the provider record needs review', function () {
    fakeStripeSession(minorAmount: 100);

    stripeWebhook(stripeSucceeded())->assertOk();

    expect(PaymentEvent::query()->sole()->status)->toBe(PaymentEventStatus::NeedsReview)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($this->payment->refresh()->review_reason)->toBe('amount_mismatch')
        ->and(License::query()->count())->toBe(0);
});

it('flags a currency mismatch', function () {
    fakeStripeSession(currency: 'eur');

    stripeWebhook(stripeSucceeded())->assertOk();

    expect($this->payment->refresh()->review_reason)->toBe('currency_mismatch')->and($this->order->refresh()->status)->toBe(OrderStatus::Pending);
});

it('records events for unknown payments or unknown types as ignored', function () {
    $unknown = stripeSucceeded('evt_u', '01UNKNOWNPAYMENTID000000');
    $unknown['data']['object']['id'] = 'cs_unknown';
    $unknown['data']['object']['payment_intent'] = 'pi_unknown';
    stripeWebhook($unknown)->assertOk();
    stripeWebhook(['id' => 'evt_t', 'type' => 'customer.created', 'created' => time(), 'data' => ['object' => ['id' => 'cus_1']]])->assertOk();

    expect(PaymentEvent::query()->where('status', PaymentEventStatus::Ignored->value)->count())->toBe(2);
});

it('rejects an oversized body and an unknown driver', function () {
    config(['billing.webhook.max_body_bytes' => 50]);
    stripeWebhook(stripeSucceeded())->assertStatus(413);

    expect($this->postJson('/hooks/payments/paypal', [])->status())->toBeIn([404, 405]);
});

it('verifies the iyzico signature and settles the payment', function () {
    $payment = app(PaymentRecorder::class)->open($this->scenario->placeOrder(), PaymentKind::Checkout, GatewayKey::Iyzico);
    $payment->forceFill(['provider_session_ref' => 'tok-1'])->save();
    Http::fake(['*/payment/iyzipos/checkoutform/auth/ecom/detail' => Http::response([
        'status' => 'success', 'paymentStatus' => 'SUCCESS', 'paymentId' => '9001', 'paidPrice' => 1200.0, 'price' => 1200.0, 'currency' => 'TRY',
        'cardAssociation' => 'MASTER_CARD', 'lastFourDigits' => '0008',
    ])]);

    $event = ['iyziEventType' => 'CHECKOUT_FORM_AUTH', 'iyziEventTime' => time() * 1000, 'iyziReferenceCode' => 'ref-1', 'paymentId' => '9001', 'token' => 'tok-1', 'paymentConversationId' => $payment->public_id, 'status' => 'SUCCESS'];
    $body = json_encode($event);
    $signature = hash_hmac('sha256', 'secret-example'.'CHECKOUT_FORM_AUTH'.'9001'.'tok-1'.$payment->public_id.'SUCCESS', 'secret-example');

    $this->call('POST', '/hooks/payments/iyzico', [], [], [], ['HTTP_X_IYZ_SIGNATURE_V3' => 'deadbeef', 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
    expect(PaymentEvent::query()->count())->toBe(0);

    $this->call('POST', '/hooks/payments/iyzico', [], [], [], ['HTTP_X_IYZ_SIGNATURE_V3' => $signature, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Succeeded)
        ->and($payment->card_last4)->toBe('0008')
        ->and($payment->order->refresh()->status)->toBe(OrderStatus::Fulfilled);
});

it('settles a provider refund event: refund row, payment refunded, ledger balanced, credit note issued', function () {
    fakeStripeSession();
    stripeWebhook(stripeSucceeded())->assertOk();

    stripeWebhook(['id' => 'evt_r', 'type' => 'refund.updated', 'created' => time(), 'data' => ['object' => [
        'id' => 're_1', 'status' => 'succeeded', 'payment_intent' => 'pi_1', 'amount' => 120000, 'currency' => 'try', 'metadata' => [],
    ]]])->assertOk();

    $refund = Refund::query()->sole();
    expect($refund->status->value)->toBe('succeeded')
        ->and($refund->credit_note_id)->not->toBeNull()
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($this->order->refresh()->status)->toBe(OrderStatus::Refunded)
        ->and(app(LedgerService::class)->balance($this->scenario->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000');

    // Aynı iade ikinci kez gelirse ikinci iade satırı açılmaz.
    stripeWebhook(['id' => 'evt_r2', 'type' => 'refund.updated', 'created' => time(), 'data' => ['object' => ['id' => 're_1', 'status' => 'succeeded', 'payment_intent' => 'pi_1', 'amount' => 120000, 'currency' => 'try', 'metadata' => []]]])->assertOk();
    expect(Refund::query()->count())->toBe(1);
});

it('suspends entitlements when a dispute opens and restores them when it is won', function () {
    fakeStripeSession();
    stripeWebhook(stripeSucceeded())->assertOk();
    $license = License::query()->sole();

    $dispute = fn (string $id, string $type, string $status) => stripeWebhook(['id' => $id, 'type' => $type, 'created' => time(), 'data' => ['object' => [
        'id' => 'dp_1', 'status' => $status, 'payment_intent' => 'pi_1', 'amount' => 120000, 'currency' => 'try', 'reason' => 'fraudulent', 'evidence_details' => ['due_by' => time() + 86400],
    ]]])->assertOk();

    $dispute('evt_d1', 'charge.dispute.created', 'needs_response');
    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Disputed)
        ->and($license->refresh()->status->value)->toBe('suspended')
        ->and(PaymentDispute::query()->sole()->status)->toBe(DisputeStatus::NeedsResponse);

    $dispute('evt_d2', 'charge.dispute.closed', 'won');
    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Succeeded)
        ->and($license->refresh()->status->value)->toBe('active')
        ->and(PaymentDispute::query()->sole()->status)->toBe(DisputeStatus::Won);
});

it('books a lost dispute as a chargeback and cancels the subscription', function () {
    fakeStripeSession();
    stripeWebhook(stripeSucceeded())->assertOk();
    $payload = fn (string $status) => ['id' => 'dp_9', 'status' => $status, 'payment_intent' => 'pi_1', 'amount' => 120000, 'currency' => 'try', 'reason' => 'fraudulent'];

    stripeWebhook(['id' => 'evt_l1', 'type' => 'charge.dispute.created', 'created' => time(), 'data' => ['object' => $payload('needs_response')]])->assertOk();
    stripeWebhook(['id' => 'evt_l2', 'type' => 'charge.dispute.closed', 'created' => time(), 'data' => ['object' => $payload('lost')]])->assertOk();

    expect($this->payment->refresh()->status)->toBe(PaymentStatus::Refunded)
        ->and(License::query()->sole()->status->value)->toBe('suspended')
        ->and(app(LedgerService::class)->balance($this->scenario->customer, 'TRY', LedgerAccount::Receivable))->toBe('1200.0000')
        ->and(Subscription::query()->sole()->status)->toBe(SubscriptionStatus::Cancelled)
        ->and(Subscription::query()->sole()->cancel_reason)->toBe(CancelReason::Chargeback);
});
