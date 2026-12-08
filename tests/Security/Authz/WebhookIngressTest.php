<?php

use App\Models\Billing\Payment;
use App\Models\Billing\PaymentEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| Dışarıdan imzalı gelen uçlar (ödeme, e-posta, SMS): kimliksiz, yanlış imzalı, eski zaman damgalı, aşırı büyük ve
| bilinmeyen sağlayıcılı çağrılar durum değiştirmemeli, sır sızdırmamalı ve kuyruğa iş atmamalıdır.
*/

beforeEach(function () {
    Http::preventStrayRequests();
    config([
        'billing.gateway_routes' => ['stripe' => ['TRY', 'EUR'], 'iyzico' => ['TRY'], 'fake' => ['USD']],
        'billing.gateways.stripe.secret_key' => 'sk_test_example',
        'billing.gateways.stripe.webhook_secret' => 'whsec_security_test',
        'billing.live_mode' => false,
    ]);
});

/** Stripe biçiminde (zaman damgalı HMAC) imza üretir. */
function stripeSignatureHeader(string $body, string $secret, ?int $at = null): string
{
    $at ??= time();

    return 't='.$at.',v1='.hash_hmac('sha256', $at.'.'.$body, $secret);
}

function postWebhook(string $path, string $body, array $headers = []): TestResponse
{
    $server = ['CONTENT_TYPE' => 'application/json'];

    foreach ($headers as $name => $value) {
        $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
    }

    return test()->call('POST', $path, [], [], [], $server, $body);
}

it('refuses payment webhooks that are unsigned, wrongly signed or replayed with a stale timestamp, writing nothing', function (string $case) {
    $body = json_encode(['id' => 'evt_sec_1', 'type' => 'checkout.session.completed', 'created' => time(), 'data' => ['object' => ['id' => 'cs_x', 'payment_status' => 'paid']]]);

    $headers = match ($case) {
        'no signature' => [],
        'wrong secret' => ['Stripe-Signature' => stripeSignatureHeader($body, 'whsec_attacker')],
        'stale timestamp' => ['Stripe-Signature' => stripeSignatureHeader($body, 'whsec_security_test', time() - 7200)],
        'tampered body' => ['Stripe-Signature' => stripeSignatureHeader($body.' ', 'whsec_security_test')],
        'garbage header' => ['Stripe-Signature' => 'v1=zzzz,t=notatime'],
        'empty header' => ['Stripe-Signature' => ''],
    };

    postWebhook('/hooks/payments/stripe', $body, $headers)->assertStatus(400)->assertJsonPath('status', 'invalid_signature');

    expect(PaymentEvent::query()->count())->toBe(0)->and(Payment::query()->count())->toBe(0);
})->with(['no signature', 'wrong secret', 'stale timestamp', 'tampered body', 'garbage header', 'empty header']);

it('fails closed when the provider secret is not configured', function () {
    config(['billing.gateways.stripe.webhook_secret' => '']);
    $body = '{"id":"evt_empty","type":"x"}';

    // Boş sır ile hesaplanan imza da kabul edilmemeli.
    postWebhook('/hooks/payments/stripe', $body, ['Stripe-Signature' => stripeSignatureHeader($body, '')])->assertStatus(400);
    expect(PaymentEvent::query()->count())->toBe(0);
});

it('closes the test gateway outside local and testing, and rejects unknown drivers and wrong methods', function () {
    expect($this->post('/hooks/payments/unknown-driver', [])->getStatusCode())->toBeIn([404, 405]);
    expect($this->get('/hooks/payments/stripe')->getStatusCode())->toBeIn([404, 405]);

    app()->detectEnvironment(fn (): string => 'production');
    postWebhook('/hooks/payments/fake', '{"id":"e1","type":"payment.succeeded"}', ['X-Fake-Signature' => 'anything'])->assertNotFound();
});

it('answers an oversized payment webhook body with 413 before verifying anything', function () {
    config(['billing.webhook.max_body_bytes' => 1024]);

    postWebhook('/hooks/payments/stripe', str_repeat('A', 4096), ['Stripe-Signature' => 't=1,v1=00'])->assertStatus(413);
});

it('honors the optional source IP allowlist for payment webhooks', function () {
    config(['billing.webhook.allowed_ips' => ['203.0.113.10']]);

    postWebhook('/hooks/payments/stripe', '{}', ['Stripe-Signature' => 't=1,v1=00'])->assertForbidden();
});

it('rate limits the payment webhook endpoint per source', function () {
    config(['billing.webhook.rate_limit_per_minute' => 5]);
    $statuses = [];

    foreach (range(1, 12) as $_) {
        $statuses[] = postWebhook('/hooks/payments/stripe', '{}', ['Stripe-Signature' => 't=1,v1=00'])->getStatusCode();
    }

    expect($statuses)->toContain(429)->and(array_count_values($statuses)[429] ?? 0)->toBeGreaterThanOrEqual(1);
})->skip(fn (): bool => ! RateLimiter_hasNamedLimiter('billing-webhook'), 'billing-webhook limiter is not registered');

/** Adlandırılmış sınırlayıcı kayıtlı mı? (kayıtlı değilse `throttle:` ara katmanı hata verir). */
function RateLimiter_hasNamedLimiter(string $name): bool
{
    return RateLimiter::limiter($name) !== null;
}

it('rejects mail and sms provider callbacks without a valid token or signature and queues nothing', function (string $path) {
    Bus::fake();

    $response = postWebhook($path, json_encode(['RecordType' => 'Delivery', 'MessageID' => 'm1', 'Recipient' => 'a@example.test']));

    expect($response->getStatusCode())->toBeIn([401, 403, 404]);
    Bus::assertNothingDispatched();
})->with(['/hooks/comms/mail/postmark', '/hooks/comms/mail/mailgun', '/hooks/comms/mail/unknown', '/hooks/comms/sms/netgsm', '/hooks/comms/sms/unknown']);

it('treats an empty configured comms token as "no access", not as "any token"', function () {
    Bus::fake();
    config(['comms.hooks.postmark.token' => '']);

    postWebhook('/hooks/comms/mail/postmark', '{"RecordType":"Delivery","MessageID":"m1"}', ['X-Comms-Token' => ''])->assertStatus(401);
    Bus::assertNothingDispatched();
});

it('accepts a mail callback only with the exact configured token', function () {
    Bus::fake();
    config(['comms.hooks.postmark.token' => 'correct-horse-battery-staple']);
    $body = '{"RecordType":"Delivery","MessageID":"m1","Recipient":"a@example.test"}';

    postWebhook('/hooks/comms/mail/postmark', $body, ['X-Comms-Token' => 'correct-horse-battery-stapl'])->assertStatus(401);
    postWebhook('/hooks/comms/mail/postmark', $body, ['X-Comms-Token' => 'CORRECT-HORSE-BATTERY-STAPLE'])->assertStatus(401);
    postWebhook('/hooks/comms/mail/postmark', $body, ['X-Comms-Token' => 'correct-horse-battery-staple'])->assertStatus(202);
});

it('does not echo secrets or stack details in any webhook refusal', function () {
    $response = postWebhook('/hooks/payments/stripe', '{"x":1}', ['Stripe-Signature' => 'bad']);

    expect($response->getContent())->not->toContain('whsec_security_test')->not->toContain('sk_test_example')->not->toContain('Stack trace');
});
