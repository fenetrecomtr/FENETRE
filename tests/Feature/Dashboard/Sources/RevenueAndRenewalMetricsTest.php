<?php

use App\Contracts\Dashboard\RenewalMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\License;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use App\Support\Dashboard\Direction;
use App\Support\Dashboard\Sources\EloquentRevenueMetrics;

function dashPaid(string $amount, Currency $currency = Currency::TRY, ?string $paidAt = null): Payment
{
    return Payment::factory()->succeeded()->create(['amount' => $amount, 'currency' => $currency, 'paid_at' => $paidAt ?? now()]);
}

function dashLiveSubscription(BillingPeriod $period, string $unitAmount, Currency $currency = Currency::TRY, SubscriptionStatus $status = SubscriptionStatus::Active, array $attributes = []): Subscription
{
    $subscription = Subscription::factory()->create(['billing_period' => $period, 'currency' => $currency, 'status' => $status] + $attributes);
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'unit_amount' => $unitAmount, 'quantity' => 2]);

    return $subscription;
}

it('sums collected revenue per currency without mixing them and subtracts successful refunds', function () {
    dashPaid('100.5000');
    dashPaid('200.2500');
    dashPaid('50.0000', Currency::EUR);
    dashPaid('999.0000', Currency::USD, now()->subDays(60)->toDateTimeString()); // dönem dışı
    Payment::factory()->create(['amount' => '777.0000', 'status' => PaymentStatus::Failed]); // tahsil edilmedi
    Refund::factory()->succeeded()->create(['payment_id' => dashPaid('10.0000')->id, 'amount' => '4.2500']);
    Refund::factory()->create(['payment_id' => dashPaid('1.0000')->id, 'amount' => '1.0000']); // beklemede: düşülmez

    $collected = app(RevenueMetrics::class)->collected(DashboardFilter::forPreset(DashboardRangePreset::Last30Days))->value;

    expect($collected['TRY']->amount)->toBe('307.5000')
        ->and($collected['EUR']->amount)->toBe('50.0000')
        ->and($collected['USD']->amount)->toBe('0.0000')
        ->and(is_string($collected['TRY']->amount))->toBeTrue();
});

it('adds a trend only when a single currency is selected', function () {
    dashPaid('300.0000');
    dashPaid('100.0000', Currency::TRY, now()->subDays(40)->toDateTimeString());
    $metrics = app(RevenueMetrics::class);

    $all = $metrics->collected(DashboardFilter::forPreset(DashboardRangePreset::Last30Days));
    $try = $metrics->collected(DashboardFilter::forPreset(DashboardRangePreset::Last30Days, Currency::TRY));

    expect($all->trend)->toBeNull()
        ->and(array_keys($try->value))->toBe(['TRY'])
        ->and($try->trend->direction)->toBe(Direction::Up)
        ->and($try->trend->percent)->toBe('200.00');
});

it('reports real zeros for every currency when nothing was collected', function () {
    $result = app(RevenueMetrics::class)->collected(DashboardFilter::forPreset(DashboardRangePreset::Last30Days));

    expect($result->isUnavailable())->toBeFalse()
        ->and(array_map(fn ($money) => $money->amount, $result->value))->toBe(['TRY' => '0.0000', 'USD' => '0.0000', 'EUR' => '0.0000']);
});

it('computes MRR from live subscriptions: monthly x1, yearly /12, one-time excluded, inactive excluded', function () {
    dashLiveSubscription(BillingPeriod::Monthly, '100.0000'); // 2 x 100 = 200
    dashLiveSubscription(BillingPeriod::Yearly, '600.0000'); // 2 x 600 / 12 = 100
    dashLiveSubscription(BillingPeriod::OneTime, '999.0000');
    dashLiveSubscription(BillingPeriod::Monthly, '50.0000', Currency::EUR, SubscriptionStatus::PastDue); // 100 EUR
    dashLiveSubscription(BillingPeriod::Monthly, '500.0000', Currency::TRY, SubscriptionStatus::Cancelled);
    dashLiveSubscription(BillingPeriod::Monthly, '500.0000', Currency::TRY, SubscriptionStatus::Trialing);

    $mrr = app(RevenueMetrics::class)->mrr(DashboardFilter::forPreset(DashboardRangePreset::Last30Days))->value;

    expect($mrr['TRY']->amount)->toBe('300.0000')
        ->and($mrr['EUR']->amount)->toBe('100.0000')
        ->and($mrr['USD']->amount)->toBe('0.0000');
});

it('ignores removed subscription items in MRR', function () {
    $subscription = dashLiveSubscription(BillingPeriod::Monthly, '100.0000');
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'unit_amount' => '5000.0000', 'status' => ItemStatus::Removed]);

    $mrr = app(RevenueMetrics::class)->mrr(DashboardFilter::forPreset(DashboardRangePreset::Last30Days, Currency::TRY))->value;

    expect($mrr['TRY']->amount)->toBe('200.0000');
});

it('counts active licenses that have no live subscription as unpriced', function () {
    $priced = License::factory()->create();
    License::factory()->create();
    dashLiveSubscription(BillingPeriod::Monthly, '10.0000', attributes: ['license_id' => $priced->id]);

    expect(app(EloquentRevenueMetrics::class)->unpricedLicenseCount()->value)->toBe(1);
});

it('builds a gap-free-enough series per currency with the requested grain', function () {
    dashPaid('10.0000', Currency::TRY, now()->subDays(2)->toDateTimeString());
    dashPaid('5.0000', Currency::TRY, now()->subDays(2)->toDateTimeString());
    dashPaid('7.0000', Currency::TRY, now()->toDateTimeString());
    dashPaid('3.0000', Currency::EUR, now()->toDateTimeString());
    $filter = DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

    $daily = app(RevenueMetrics::class)->series($filter, 'day')->value;
    $monthly = app(RevenueMetrics::class)->series($filter, 'month')->value;

    expect(array_keys($daily))->toEqualCanonicalizing(['TRY', 'EUR'])
        ->and($daily['TRY'])->toHaveCount(2)
        ->and($daily['TRY'][0]->amount)->toBe('15.0000')
        ->and(array_sum(array_map(fn ($p) => (float) $p->amount, $monthly['TRY'])))->toBe(22.0)
        ->and(app(RevenueMetrics::class)->series(DashboardFilter::forPreset(DashboardRangePreset::Last7Days, Currency::USD), 'week')->isEmpty())->toBeTrue();
});

it('lists failed payments with the failure code only and counts them', function () {
    Payment::factory()->create(['status' => PaymentStatus::Failed, 'failure_code' => 'card_declined', 'failure_message' => 'secret provider text']);
    Payment::factory()->create(['status' => PaymentStatus::Succeeded]);
    $filter = DashboardFilter::forPreset(DashboardRangePreset::Last30Days);

    $rows = app(RevenueMetrics::class)->failures($filter, 8)->value;

    expect($rows)->toHaveCount(1)
        ->and($rows[0]->reason)->toBe('card_declined')
        ->and(json_encode((array) $rows[0]))->not->toContain('secret provider text')
        ->and(app(RevenueMetrics::class)->failureCount($filter)->value)->toBe(1);
});

it('lists upcoming renewals with item totals in the subscription currency and flags amounts at risk', function () {
    $due = dashLiveSubscription(BillingPeriod::Monthly, '100.0000', attributes: ['current_period_end' => now()->addDays(5)]);
    dashLiveSubscription(BillingPeriod::Monthly, '10.0000', Currency::EUR, SubscriptionStatus::PastDue, ['current_period_end' => now()->addDays(2)]);
    dashLiveSubscription(BillingPeriod::Monthly, '10.0000', attributes: ['current_period_end' => now()->addDays(90)]); // çok uzak
    dashLiveSubscription(BillingPeriod::Monthly, '10.0000', attributes: ['current_period_end' => now()->addDays(3), 'cancel_at_period_end' => true]); // yenilenmeyecek

    $metrics = app(RenewalMetrics::class);
    $rows = $metrics->upcoming(30, 8)->value;
    $atRisk = $metrics->atRiskAmount(30)->value;

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->publicId)->toBe(Subscription::query()->where('current_period_end', '<=', now()->addDays(3))->first()->public_id)
        ->and($rows[1]->publicId)->toBe($due->public_id)
        ->and($rows[1]->amount->amount)->toBe('200.0000')
        ->and($atRisk['EUR']->amount)->toBe('20.0000')
        ->and($atRisk['TRY']->amount)->toBe('0.0000');
});

it('returns an empty renewals state when nothing is due', function () {
    expect(app(RenewalMetrics::class)->upcoming(30, 8)->isEmpty())->toBeTrue();
});
