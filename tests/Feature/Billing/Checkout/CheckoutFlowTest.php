<?php

use App\Enums\Billing\OrderStatus;
use App\Models\Billing\BillingProfile;
use App\Models\Billing\Coupon;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Customer;
use App\Services\Accounts\Mail\PasswordLinkMail;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Profiles\BillingProfileResolver;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\Accounts;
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
    BillingFixtures::taxRate('DE', '19.0000');
    $this->plan = BillingFixtures::plan('pro', ['TRY' => ['monthly' => '1000.00', 'yearly' => '10000.00'], 'EUR' => ['monthly' => '30.00']]);
    $this->module = BillingFixtures::module('crm', ['TRY' => ['monthly' => '200.00']]);
    $this->plan->forceFill(['is_purchasable' => true])->save();
    $this->module->forceFill(['is_purchasable' => true])->save();
});

it('places one order and redirects to the hosted payment page', function () {
    $response = $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro'));

    $response->assertStatus(303)->assertRedirectContains('https://gateway.invalid/pay/');

    $order = Order::query()->sole();
    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->total)->toBe('1200.0000')
        ->and($order->access_token_hash)->not->toBeNull()
        ->and(Customer::query()->count())->toBe(1)
        ->and(Payment::query()->sole()->provider_session_ref)->toStartWith('fake_cs_');
});

it('turns a double click or repeated submit with the same token into a single order', function () {
    $payload = CheckoutHelpers::payload('pro');

    $first = $this->post(route('billing.checkout.store'), $payload);
    $second = $this->post(route('billing.checkout.store'), $payload);

    expect($second->headers->get('Location'))->toBe($first->headers->get('Location'))
        ->and(Order::query()->count())->toBe(1)
        ->and(Payment::query()->count())->toBe(1)
        ->and(FakeGateway::$created)->toHaveCount(1);
});

it('retries a gateway outage with the same token on the same order', function () {
    $payload = CheckoutHelpers::payload('pro');

    // Sağlayıcı oturumu açılamıyor: sipariş korunur, müşteri hata görür.
    config(['billing.gateway_routes' => ['fake' => ['EUR']]]);
    $this->post(route('billing.checkout.store'), $payload)->assertSessionHasErrors('form');
    expect(Order::query()->count())->toBe(1);

    // Sağlayıcı geri geldi: aynı belirteç aynı siparişe oturum açar, ikinci sipariş oluşmaz.
    config(['billing.gateway_routes' => ['fake' => ['TRY', 'EUR']]]);
    $this->post(route('billing.checkout.store'), $payload)->assertStatus(303);

    expect(Order::query()->count())->toBe(1);
});

it('ignores a client-supplied price and always charges the server-side total', function () {
    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['amount' => '1', 'total' => '1']))->assertStatus(303);

    expect(Order::query()->sole()->total)->toBe('1200.0000');
});

it('rejects a stale expected total', function () {
    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['expected_total' => '1.0000']))
        ->assertSessionHasErrors('form');

    expect(Order::query()->count())->toBe(0);
});

it('rejects bot submissions silently or with a verification error', function () {
    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['website' => 'http://spam.example']))->assertRedirect();
    expect(Order::query()->count())->toBe(0);

    $tooFast = CheckoutHelpers::payload('pro', ['rendered_at' => Crypt::encryptString((string) now()->getTimestamp())]);
    $this->post(route('billing.checkout.store'), $tooFast)->assertSessionHasErrors('form');
    expect(Order::query()->count())->toBe(0);
});

it('requires a valid Turkish tax number', function () {
    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['tax_id' => '1234567891']))
        ->assertSessionHasErrors('tax_id');

    expect(Order::query()->count())->toBe(0);
});

it('applies a valid coupon on the server', function () {
    $coupon = Coupon::factory()->percent('10.00')->create(['code' => 'YUZDE10']);

    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['coupon' => 'yuzde10']))->assertStatus(303);

    $order = Order::query()->sole();
    expect($order->coupon_id)->toBe($coupon->id)
        ->and($order->discount_total)->toBe('100.0000')
        ->and($order->total)->toBe('1080.0000');
});

it('reports an unknown coupon', function () {
    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['coupon' => 'NOPE']))->assertSessionHasErrors('coupon');
    expect(Order::query()->count())->toBe(0);
});

it('reverse-charges a verified EU business customer', function () {
    Http::fake(['*vat/*' => Http::response(['isValid' => true, 'userError' => 'VALID'])]);
    $this->plan->prices()->firstOrCreate(['currency' => 'EUR', 'billing_period' => 'monthly'], ['amount' => '30.00']);

    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['currency' => 'EUR', 'country' => 'DE', 'tax_id' => 'DE123456789', 'email' => 'de@example.test']))->assertStatus(303);

    $order = Order::query()->sole();
    expect($order->tax_total)->toBe('0.0000')->and($order->total)->toBe('30.0000');
});

it('does not create or touch a customer when the email is registered with another tax number', function () {
    Mail::fake();
    $existing = BillingFixtures::customer('TR', '9999999999');
    $existing->forceFill(['email' => 'alici@example.test'])->save();

    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro'))->assertRedirect(Accounts::url('login'));

    expect(Customer::query()->count())->toBe(1)
        ->and(Order::query()->count())->toBe(0);
    Mail::assertQueued(PasswordLinkMail::class, fn (PasswordLinkMail $mail) => $mail->hasTo('alici@example.test'));
});

it('never places an order for a registered email, even with the matching tax number', function () {
    Mail::fake();
    $existing = BillingFixtures::customer('TR', '1234567890');
    $existing->forceFill(['email' => 'alici@example.test'])->save();
    $profile = app(BillingProfileResolver::class)->forCustomer($existing);
    $profile->forceFill(['billing_name' => 'Kayıtlı Unvan', 'address' => 'Kayıtlı Adres'])->save();

    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['name' => 'Saldırgan Unvan', 'address' => 'Başka Adres']))
        ->assertRedirect(Accounts::url('login'));

    expect(Order::query()->count())->toBe(0)
        ->and(BillingProfile::query()->where('customer_id', $existing->id)->value('address'))->toBe('Kayıtlı Adres');
    Mail::assertQueued(PasswordLinkMail::class, fn (PasswordLinkMail $mail) => $mail->hasTo('alici@example.test'));
});

it('answers a registered email identically whatever tax number is guessed', function () {
    Mail::fake();
    $existing = BillingFixtures::customer('TR', '1234567890');
    $existing->forceFill(['email' => 'alici@example.test'])->save();

    $matching = $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro'));
    $different = $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['tax_id' => '']));

    expect($matching->headers->get('Location'))->toBe($different->headers->get('Location'))
        ->and(Order::query()->count())->toBe(0);
});

it('records funnel events without personal data', function () {
    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro'))->assertStatus(303);

    $logs = Activity::query()->where('log_name', 'billing_conversion')->get();

    expect($logs->pluck('event')->all())->toContain('checkout_placed')
        ->and(json_encode($logs->pluck('properties')))->not->toContain('alici@example.test');
});
