<?php

use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Invoice;
use App\Models\Billing\Order;
use App\Models\License;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Billing\Checkout\CheckoutLinks;
use App\Services\Billing\Gateways\FakeGateway;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\Billing\CheckoutHelpers;

beforeEach(function () {
    config([
        'billing.oss.enabled' => false,
        'billing.seller_country' => 'TR',
        'billing.gateway_routes' => ['fake' => ['TRY', 'EUR', 'USD']],
        'billing.checkout.turnstile.site_key' => null,
        'billing.checkout.turnstile.secret_key' => null,
        'billing.checkout.turnstile.required' => false,
    ]);
    FakeGateway::reset();
    PurchaseScenario::captureNotifications();
    BillingFixtures::taxRate('TR', '20.0000');
    BillingFixtures::plan('pro')->forceFill(['is_purchasable' => true])->save();

    $this->place = function (array $overrides = []): Order {
        $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', $overrides))->assertStatus(303);

        return Order::query()->latest('id')->firstOrFail();
    };
    $this->order = ($this->place)();
});

/** Müşteri alanındaki imzalı fatura indirme yolunun öneki; yapılandırmadan türetilir (sabit yazılmaz). */
function downloadPath(): string
{
    return app(CustomerAreaUrls::class)->path('download', 'tr');
}

it('shows the success page with order data, the license key once and the portal link', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);

    $response = $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();
    $license = License::query()->sole();

    $response->assertSee($this->order->number)
        ->assertSee($license->key)
        ->assertSee(__('site_checkout.result.success.title', [], 'tr'))
        ->assertSee(Accounts::path('login', 'tr'), false)
        ->assertSee('1.200,00');

    expect($response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('offers the signed invoice download once the invoice exists', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);

    $html = $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk()->getContent();
    $invoice = Invoice::query()->where('order_id', $this->order->id)->firstOrFail();

    expect($html)->toContain($invoice->number)
        ->and($html)->toContain(downloadPath().$invoice->public_id);
});

it('keeps the success page safe to refresh: no second key, invoice or order', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $url = CheckoutHelpers::returnUrl($this->order);

    $this->get($url)->assertOk();
    $this->get($url)->assertOk();

    expect(Invoice::query()->where('order_id', $this->order->id)->count())->toBe(1)
        ->and(License::query()->count())->toBe(1)
        ->and(Order::query()->count())->toBe(1);
});

it('replaces the license key by an e-mail notice after the reveal window', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $url = CheckoutHelpers::returnUrl($this->order);
    $this->get($url)->assertOk();

    $this->travel(10)->minutes();

    $this->get($url)->assertOk()
        ->assertDontSee(License::query()->sole()->key)
        ->assertSee('alici@example.test');
});

it('waits for a pending payment and refreshes itself without JavaScript', function () {
    $response = $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();

    $response->assertSee('<meta http-equiv="refresh" content="5">', false)
        ->assertSee(__('site_checkout.result.processing.title', [], 'tr'));
});

it('stops refreshing and offers the incomplete state when the pending payment is overdue', function () {
    $this->travel(5)->minutes();
    $this->order->refresh();

    $response = $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();

    $response->assertDontSee('http-equiv="refresh"', false)
        ->assertSee(__('site_checkout.result.incomplete.title', [], 'tr'));
});

it('offers a retry and a new order after a declined payment', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Failed);

    $response = $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();

    $response->assertSee(__('site_checkout.result.failed.title', [], 'tr'))
        ->assertSee('/pay/'.$this->order->public_id.'/start', false)
        ->assertSee(route('billing.checkout', ['lang' => 'tr']), false);
});

it('tells the buyer the payment was abandoned on the cancel page and keeps the order retryable', function () {
    $url = app(CheckoutLinks::class)->cancelUrl($this->order);
    $this->travel(5)->minutes();

    $this->get($url)->assertOk()
        ->assertSee(__('site_checkout.result.abandoned.title', [], 'tr'))
        ->assertSee('/pay/'.$this->order->public_id.'/start', false);

    expect($this->order->refresh()->status)->toBe(OrderStatus::Pending);
});

it('explains an expired order and offers a new checkout instead of a retry', function () {
    $this->order->forceFill(['status' => OrderStatus::Expired, 'expires_at' => now()->subHour()])->save();

    $response = $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();

    $response->assertSee(__('site_checkout.result.expired.title', [], 'tr'))
        ->assertDontSee('/start', false)
        ->assertSee(route('billing.checkout', ['lang' => 'tr']), false);
});

it('speaks the language of the order', function () {
    $order = ($this->place)(['lang' => 'de', 'email' => 'de@example.test', 'checkout_token' => (string) Str::ulid()]);

    $this->get(CheckoutHelpers::returnUrl($order))
        ->assertOk()
        ->assertSee('<html lang="de"', false)
        ->assertSee('Zahlung wird bestätigt');
});

it('renders the signed pay link with the order summary and a POST-only pay button', function () {
    $link = app(CheckoutLinks::class)->payUrl($this->order);

    $response = $this->get($link)->assertOk();

    $response->assertSee($this->order->number)
        ->assertSee('1.200,00')
        ->assertSee(__('site_checkout.actions.pay', [], 'tr'))
        ->assertSee('method="post" action="', false)
        ->assertSee('/pay/'.$this->order->public_id.'/start', false);

    expect($response->headers->get('X-Robots-Tag'))->toContain('noindex');
});

it('replaces the pay button with an explanation for an order that is already paid', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();

    $this->get(app(CheckoutLinks::class)->payUrl($this->order->refresh()))
        ->assertOk()
        ->assertSee(__('site_checkout.pay.reasons.paid', [], 'tr'))
        ->assertDontSee('/start', false);
});

it('replaces the pay button for an expired order', function () {
    $this->order->forceFill(['expires_at' => now()->subMinute()])->save();

    $this->get(URL::temporarySignedRoute('billing.pay', now()->addHour(), ['order' => $this->order->public_id]))
        ->assertOk()
        ->assertSee(__('site_checkout.pay.reasons.expired', [], 'tr'))
        ->assertDontSee('/start', false);
});

it('shows the refusal on the pay page when the payment cannot be opened', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $retry = URL::temporarySignedRoute('billing.pay.start', now()->addHour(), ['order' => $this->order->public_id]);

    $this->post($retry)->assertStatus(422)->assertSee(__('billing_checkout.errors.already_paid', [], 'tr'));
});

it('answers a bad or expired signature with the link-invalid page and no order data', function () {
    $unsigned = route('billing.pay', ['order' => $this->order->public_id]);

    $response = $this->get($unsigned.'?lang=en')->assertForbidden();

    $response->assertSee(__('site_checkout.link_invalid.title', [], 'en'))
        ->assertDontSee($this->order->number)
        ->assertDontSee('alici@example.test');
    expect($response->headers->get('X-Robots-Tag'))->toContain('noindex');

    $this->get(CheckoutHelpers::expiredUrl('billing.checkout.return', ['order' => $this->order->public_id, 'token' => 'x', 'lang' => 'tr']))
        ->assertForbidden()
        ->assertSee(__('site_checkout.link_invalid.empty_title', [], 'tr'));
});

it('never carries personal data or sequential ids in the result links', function () {
    $html = $this->get(app(CheckoutLinks::class)->payUrl($this->order))->assertOk()->getContent();

    expect($html)->not->toContain('/pay/'.$this->order->id.'/')
        ->and($html)->not->toContain('order='.$this->order->id);
});

it('is rendered in every language with the same set of result texts', function (string $locale) {
    foreach (['success', 'activating', 'processing', 'failed', 'incomplete', 'abandoned', 'expired', 'cancelled', 'review'] as $state) {
        foreach (['title', 'badge', 'description'] as $field) {
            expect(trans("site_checkout.result.{$state}.{$field}", [], $locale))->not->toBe("site_checkout.result.{$state}.{$field}");
        }
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('gives no customer session or invoice to someone who only holds the return link', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $url = CheckoutHelpers::returnUrl($this->order);
    $this->flushSession();

    $html = $this->get($url)->assertOk()->assertSee(__('site_checkout.result.success.title', [], 'tr'))->getContent();

    expect($html)->not->toContain(downloadPath())
        ->not->toContain('/pdf')
        ->toContain(Accounts::url('login'));
});

it('stops handing out the invoice download an hour after the payment, even to the paying browser', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $url = CheckoutHelpers::returnUrl($this->order);

    $this->get($url)->assertOk()->assertSee(downloadPath(), false);
    $this->travel(61)->minutes();

    $this->get($url)->assertOk()->assertDontSee(downloadPath(), false);
});

it('does not turn a paid payment link into a customer session or an invoice download', function () {
    FakeGateway::settle(CheckoutHelpers::sessionOf($this->order), PaymentStatus::Succeeded);
    $this->get(CheckoutHelpers::returnUrl($this->order))->assertOk();
    $this->flushSession();

    $html = $this->get(app(CheckoutLinks::class)->payUrl($this->order->refresh()))->assertOk()->getContent();

    expect($html)->toContain(Accounts::url('login'))
        ->not->toContain('/checkout/return/')
        ->not->toContain(downloadPath());
    $this->get(Accounts::area('home'))->assertRedirect();
});
