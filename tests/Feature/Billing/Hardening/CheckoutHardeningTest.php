<?php

use App\Enums\Billing\OrderStatus;
use App\Models\Billing\Coupon;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\License;
use App\Services\Billing\Checkout\TurnstileVerifier;
use App\Services\Billing\Gateways\FakeGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\Billing\CheckoutHelpers;

beforeEach(function () {
    config([
        'billing.oss.enabled' => false,
        'billing.seller_country' => 'TR',
        'billing.gateway_routes' => ['fake' => ['TRY', 'EUR', 'USD']],
    ]);
    FakeGateway::reset();
    BillingFixtures::taxRate('TR', '20.0000');
    $plan = BillingFixtures::plan('pro', ['TRY' => ['monthly' => '1000.00', 'yearly' => '10000.00'], 'EUR' => ['monthly' => '30.00']]);
    $plan->forceFill(['is_purchasable' => true])->save();
});

it('fulfils a fully discounted first order without ever calling the payment provider', function () {
    Coupon::factory()->percent('100.00')->create(['code' => 'BEDAVA']);

    $response = $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['coupon' => 'BEDAVA']));

    $order = Order::query()->sole();
    $response->assertStatus(303)->assertRedirectContains('/checkout/return/'.$order->public_id);

    expect($order->total)->toBe('0.0000')
        ->and($order->status)->toBe(OrderStatus::Fulfilled)
        ->and($order->license_id)->not->toBeNull()
        ->and(License::query()->count())->toBe(1)
        ->and(Payment::query()->count())->toBe(0)
        ->and(FakeGateway::$created)->toBe([]);

    $this->get($response->headers->get('Location'))->assertOk();
});

it('does not fulfil a free order twice when the payment link is opened repeatedly', function () {
    Coupon::factory()->percent('100.00')->create(['code' => 'BEDAVA']);
    $first = $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['coupon' => 'BEDAVA']));
    $order = Order::query()->sole();

    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['coupon' => 'BEDAVA']));

    expect(Order::query()->where('id', $order->id)->count())->toBe(1)->and(License::query()->count())->toBe(1);
    expect($first->status())->toBe(303);
});

it('fails closed when bot protection is required but its keys are missing', function () {
    config(['billing.checkout.turnstile.site_key' => null, 'billing.checkout.turnstile.secret_key' => null, 'billing.checkout.turnstile.required' => true]);
    Log::spy();
    Http::preventStrayRequests();

    $verifier = app(TurnstileVerifier::class);

    expect($verifier->misconfigured())->toBeTrue()->and($verifier->passes('any-token', '203.0.113.1'))->toBeFalse();
    Log::shouldHaveReceived('critical')->with('billing.turnstile_misconfigured')->once();

    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro'))->assertRedirect(route('billing.checkout', ['lang' => 'tr']));
    expect(Order::query()->count())->toBe(0);
});

it('stays open without keys only when bot protection is not required (local development)', function () {
    config(['billing.checkout.turnstile.site_key' => null, 'billing.checkout.turnstile.secret_key' => null, 'billing.checkout.turnstile.required' => false]);

    expect(app(TurnstileVerifier::class)->misconfigured())->toBeFalse()->and(app(TurnstileVerifier::class)->passes(null, null))->toBeTrue();
});

it('verifies the token with Cloudflare when keys are configured', function () {
    config(['billing.checkout.turnstile.site_key' => 'site', 'billing.checkout.turnstile.secret_key' => 'secret', 'billing.checkout.turnstile.required' => true]);
    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => true])->push(['success' => false])]);

    $verifier = app(TurnstileVerifier::class);

    expect($verifier->passes('good', '203.0.113.1'))->toBeTrue()->and($verifier->passes('bad', '203.0.113.1'))->toBeFalse()->and($verifier->passes('', null))->toBeFalse();
});

it('reports a missing production Turnstile configuration from the config check command', function () {
    config(['billing.checkout.turnstile.site_key' => null, 'billing.checkout.turnstile.secret_key' => null, 'billing.checkout.turnstile.required' => true, 'billing.gateway_routes' => []]);

    $this->artisan('billing:check-config')->expectsOutputToContain(__('billing_gateways.config.turnstile_missing'))->assertFailed();
});
