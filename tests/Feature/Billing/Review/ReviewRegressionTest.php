<?php

use App\Enums\Billing\CouponRejection;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Coupon;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Services\Accounts\Mail\PasswordLinkMail;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Coupons\CouponService;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\Processing\PaymentProcessor;
use App\Services\Billing\Gateways\Processing\PaymentStateMachine;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\Billing\CheckoutHelpers;

/*
| Bağımsız inceleme (W6) regresyonları: yenilemede kupon sürekliliği, iptal edilmiş denemede tahsil edilen para,
| portal bağlantısı posta bombardımanı sınırı.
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

it('keeps a repeating coupon applicable on renewal orders even with a per-customer limit of one', function () {
    $coupons = app(CouponService::class);
    $customer = BillingFixtures::customer();
    $coupon = Coupon::factory()->create(['code' => 'TEKRAR', 'max_per_customer' => 1, 'max_redemptions' => 1]);

    $first = Order::factory()->create(['customer_id' => $customer->id, 'type' => OrderType::NewSubscription]);
    $coupons->reserve($coupon, $first, $customer, '10.0000');

    // Yeni sipariş sınırdan dolayı reddedilir; yenileme aboneliğin hakkını sürdürür ve sınırı tüketmez.
    expect(fn () => $coupons->resolve('TEKRAR', 'TRY', $customer))->toThrow(CouponRejected::class)
        ->and($coupons->resolve('TEKRAR', 'TRY', $customer, null, true)->code)->toBe('TEKRAR');

    $renewal = Order::factory()->create(['customer_id' => $customer->id, 'type' => OrderType::Renewal]);
    $coupons->reserve($coupon, $renewal, $customer, '10.0000');
    $coupons->releaseForOrder($first);

    // Yenileme kullanımı genel sınıra sayılmaz: başka müşteri kuponu hâlâ kullanabilir.
    expect($coupons->resolve('TEKRAR', 'TRY', BillingFixtures::customer())->code)->toBe('TEKRAR');
});

it('still rejects an inactive coupon for a new order but lets a running subscription keep it', function () {
    $coupons = app(CouponService::class);
    Coupon::factory()->create(['code' => 'KAPALI', 'is_active' => false]);

    $new = null;
    try {
        $coupons->resolve('KAPALI', 'TRY');
    } catch (CouponRejected $rejected) {
        $new = $rejected->reason;
    }

    expect($new)->toBe(CouponRejection::Inactive)
        ->and($coupons->resolve('KAPALI', 'TRY', null, null, true)->code)->toBe('KAPALI');
});

it('records money collected on an attempt we had already cancelled instead of dropping it', function () {
    BillingFixtures::taxRate('TR', '20.0000');
    BillingFixtures::plan('pro')->forceFill(['is_purchasable' => true])->save();
    test()->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro'))->assertStatus(303);
    $order = Order::query()->latest('id')->firstOrFail();
    $session = CheckoutHelpers::sessionOf($order);

    // Müşteri yeniden dener: ilk deneme iptal edilir (iyzico'da oturum gerçekten kapanmaz).
    test()->post(URL::temporarySignedRoute('billing.pay.start', now()->addHour(), ['order' => $order->public_id]))->assertStatus(303);
    $cancelled = Payment::query()->where('status', PaymentStatus::Cancelled->value)->firstOrFail();

    // Para ilk oturumda yine de tahsil edildi.
    FakeGateway::settle($session, PaymentStatus::Succeeded);
    $snapshot = app(GatewayRouter::class)->forKey($cancelled->gateway)->retrievePayment($session);
    app(PaymentProcessor::class)->apply($cancelled, $snapshot);

    expect($cancelled->refresh()->status)->toBe(PaymentStatus::Succeeded)
        ->and($order->refresh()->status)->toBeIn([OrderStatus::Paid, OrderStatus::Fulfilled]);
});

it('lets a cancelled payment move to succeeded but not to failed', function () {
    $states = app(PaymentStateMachine::class);

    expect($states->can(PaymentStatus::Cancelled, PaymentStatus::Succeeded))->toBeTrue()
        ->and($states->can(PaymentStatus::Cancelled, PaymentStatus::Failed))->toBeFalse();
});

it('never moves a refunded payment anywhere', function (PaymentStatus $target) {
    expect(app(PaymentStateMachine::class)->can(PaymentStatus::Refunded, $target))->toBeFalse();
})->with(PaymentStatus::cases());

it('limits password link mails per e-mail even when the source address rotates', function () {
    Mail::fake();
    BillingFixtures::customer()->forceFill(['email' => 'kurban@example.test'])->save();

    foreach (range(1, 7) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.$i])->post(Accounts::path('forgot'), ['email' => 'Kurban@Example.test'])->assertRedirect();
        $this->travel(2)->minutes();
    }

    Mail::assertQueued(PasswordLinkMail::class, (int) config('accounts.mails_per_hour'));
});
