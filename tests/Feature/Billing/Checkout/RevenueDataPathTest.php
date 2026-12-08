<?php

use App\Contracts\Dashboard\RenewalMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\BillingPeriod;
use App\Models\Billing\Order;
use App\Models\Billing\Subscription;
use App\Models\Plan;
use App\Services\Billing\Checkout\CheckoutSelection;
use App\Services\Billing\Checkout\ConversionFunnel;
use App\Services\Billing\Checkout\ConversionTracker;
use App\Services\Billing\Gateways\FakeGateway;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use Illuminate\Support\Str;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\Billing\CheckoutHelpers;

/*
| Ödeme akışından gelir ölçümlerine uzanan veri yolu: gerçek bir satın alma (form -> sağlayıcı -> dönüş -> karşılama)
| sonrasında panel kaynakları (tahsilat, MRR, yenileme) ve dönüşüm hunisi doğru sayıyı vermelidir.
*/

beforeEach(function () {
    config([
        'billing.oss.enabled' => false,
        'billing.seller_country' => 'TR',
        'billing.gateway_routes' => ['fake' => ['TRY', 'EUR', 'USD']],
    ]);
    FakeGateway::reset();
    PurchaseScenario::captureNotifications();
    BillingFixtures::taxRate('TR', '20.0000');
    BillingFixtures::plan('pro')->forceFill(['is_purchasable' => true])->save();
});

/** Formdan sipariş verir, sağlayıcıda ödenmiş sayar ve dönüş sayfasıyla karşılanmasını sağlar. */
function purchaseThroughCheckout(string $email, bool $pay = true): Order
{
    $plan = Plan::query()->where('code', 'pro')->firstOrFail();
    app(ConversionTracker::class)->quoted((string) Str::ulid(), new CheckoutSelection($plan->id, [], BillingPeriod::Monthly, 'TRY', null), 'pro');
    test()->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['email' => $email, 'checkout_token' => (string) Str::ulid()]))->assertStatus(303);
    $order = Order::query()->latest('id')->firstOrFail();

    if ($pay) {
        FakeGateway::settle(CheckoutHelpers::sessionOf($order), PaymentStatus::Succeeded);
        test()->get(CheckoutHelpers::returnUrl($order))->assertOk();
    }

    return $order->refresh();
}

it('feeds collected revenue and MRR with the net recurring amount of a checkout purchase', function () {
    $order = purchaseThroughCheckout('a@example.test');
    $filter = DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

    $collected = app(RevenueMetrics::class)->collected($filter)->value;
    $mrr = app(RevenueMetrics::class)->mrr($filter)->value;

    expect($order->status)->toBe(OrderStatus::Fulfilled)
        // Tahsilat KDV dahil toplam, MRR KDV hariç yinelenen tutardır; ikisi karışmaz.
        ->and($collected['TRY']->amount)->toBe('1200.0000')
        ->and($mrr['TRY']->amount)->toBe('1000.0000')
        ->and($collected['EUR']->amount)->toBe('0.0000');
});

it('does not count an unpaid order as revenue and counts each paid purchase once', function () {
    purchaseThroughCheckout('unpaid@example.test', false);
    purchaseThroughCheckout('paid@example.test');
    $filter = DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

    expect(app(RevenueMetrics::class)->collected($filter)->value['TRY']->amount)->toBe('1200.0000')
        ->and(app(RevenueMetrics::class)->mrr($filter)->value['TRY']->amount)->toBe('1000.0000');
});

it('lists the purchase as an upcoming renewal and drops it once the customer cancels', function () {
    $order = purchaseThroughCheckout('renew@example.test');
    $subscription = Subscription::query()->findOrFail($order->subscription_id);
    $subscription->forceFill(['current_period_end' => now()->addDays(5)])->save();
    cache()->flush();

    $upcoming = app(RenewalMetrics::class)->upcoming(30, 10);
    expect($upcoming->isUnavailable())->toBeFalse()->and($upcoming->value)->toHaveCount(1)
        ->and($upcoming->value[0]->amount->amount)->toBe('1000.0000');

    Accounts::actingAsCustomer($order->customer);
    $this->post(Accounts::area('cancel'), ['subscription' => $subscription->public_id])->assertRedirect();
    cache()->flush();

    expect(app(RenewalMetrics::class)->upcoming(30, 10)->isEmpty())->toBeTrue();
});

it('reports at-risk renewals for subscriptions without a stored payment method', function () {
    $order = purchaseThroughCheckout('risk@example.test');
    $subscription = Subscription::query()->findOrFail($order->subscription_id);
    $subscription->forceFill(['current_period_end' => now()->addDays(3), 'default_payment_method_id' => null])->save();
    cache()->flush();

    $atRisk = app(RenewalMetrics::class)->atRiskAmount(30)->value;

    expect($atRisk['TRY']->amount)->toBe('1000.0000');
});

it('computes the conversion funnel from quotes, placed orders and paid orders', function () {
    purchaseThroughCheckout('f1@example.test');
    purchaseThroughCheckout('f2@example.test', false);

    $funnel = app(ConversionFunnel::class)->between(now()->subDay(), now()->addDay());

    expect($funnel['quoted'])->toBe(2)
        ->and($funnel['placed'])->toBe(2)
        ->and($funnel['paid'])->toBe(1)
        ->and($funnel['quote_to_order'])->toBe('100.00')
        ->and($funnel['order_to_paid'])->toBe('50.00')
        ->and($funnel['overall'])->toBe('50.00');
});

it('returns null rates instead of dividing by zero for an empty funnel', function () {
    $funnel = app(ConversionFunnel::class)->between(now()->subDay(), now()->addDay());

    expect($funnel)->toBe(['quoted' => 0, 'placed' => 0, 'paid' => 0, 'quote_to_order' => null, 'order_to_paid' => null, 'overall' => null]);
});
