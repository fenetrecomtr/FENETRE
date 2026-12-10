<?php

use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\SubscriptionStatus;
use App\Enums\BillingPeriod;
use App\Models\Billing\BillingProfile;
use App\Models\Billing\Order;
use App\Models\License;
use App\Models\Plan;
use App\Services\Billing\Pricing\QuoteItem;
use App\Services\Billing\Subscriptions\RenewalService;
use App\Services\Billing\Subscriptions\SubscriptionChangeRejected;
use App\Services\Billing\Subscriptions\SubscriptionClock;
use App\Services\Billing\Subscriptions\SubscriptionService;
use App\Services\Billing\Subscriptions\TrialRejected;
use App\Services\Billing\Subscriptions\TrialService;
use App\Services\Licensing\EntitlementResolver;
use Carbon\CarbonImmutable;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    $this->scenario = new PurchaseScenario;
    PurchaseScenario::captureNotifications();
    ['subscription' => $this->subscription, 'license' => $this->license] = $this->scenario->purchase();
    $this->service = app(SubscriptionService::class);
});

it('prorates an added module over the remaining days', function () {
    // Sabit 30 günlük dönem: 15. günde kalan 15 gün, 200'lük modülün yarısı.
    $start = CarbonImmutable::parse('2030-01-01 00:00:00');
    $this->subscription->forceFill(['current_period_start' => $start, 'current_period_end' => $start->addDays(30)])->save();
    $this->travelTo($start->addDays(15));

    $order = $this->service->placeAddModuleOrder($this->subscription->refresh(), $this->scenario->module);

    expect($order->type)->toBe(OrderType::AddModule)
        ->and($order->subtotal)->toBe('100.0000')
        ->and($order->period_end->equalTo($this->subscription->current_period_end))->toBeTrue();
});

it('caps the prorated module price at the unit price when the whole period remains', function () {
    $start = CarbonImmutable::parse('2030-01-01 00:00:00');
    $this->subscription->forceFill(['current_period_start' => $start, 'current_period_end' => $start->addDays(30)])->save();
    $this->travelTo($start->subDays(5));

    $order = $this->service->placeAddModuleOrder($this->subscription->refresh(), $this->scenario->module);

    expect($order->subtotal)->toBe('200.0000');
});

it('adds a module on payment: subscription item, license entitlement and the next renewal includes it', function () {
    $order = $this->service->placeAddModuleOrder($this->subscription, $this->scenario->module);
    $this->scenario->succeed($this->scenario->openPayment($order), null);

    expect($this->subscription->items()->where('kind', ItemKind::Module->value)->count())->toBe(1)
        ->and(app(EntitlementResolver::class)->keysFor($this->license->refresh()))->toContain('crm');

    $this->travelTo($this->subscription->refresh()->next_invoice_at->addMinute());
    app(RenewalService::class)->run();

    // Plan 1000 + modül 200, KDV %20.
    expect(Order::query()->where('type', OrderType::Renewal->value)->sole()->total)->toBe('1440.0000');
});

it('rejects adding a module that is already in the subscription', function () {
    $order = $this->service->placeAddModuleOrder($this->subscription, $this->scenario->module);
    $this->scenario->succeed($this->scenario->openPayment($order), null);

    expect(fn () => $this->service->placeAddModuleOrder($this->subscription->refresh(), $this->scenario->module))->toThrow(SubscriptionChangeRejected::class);
});

it('removes a module at period end without a refund and drops the entitlement on renewal', function () {
    $order = $this->service->placeAddModuleOrder($this->subscription, $this->scenario->module);
    $this->scenario->succeed($this->scenario->openPayment($order), null);
    $item = $this->subscription->items()->where('kind', ItemKind::Module->value)->sole();

    $this->service->scheduleModuleRemoval($item);
    expect($item->refresh()->status)->toBe(ItemStatus::ScheduledRemoval);

    $this->travelTo($this->subscription->refresh()->current_period_end->addMinute());
    app(RenewalService::class)->run();

    expect($item->refresh()->status)->toBe(ItemStatus::Removed)
        ->and(app(EntitlementResolver::class)->keysFor($this->license->refresh()))->not->toContain('crm');
});

it('upgrades a plan immediately with a prorated difference and switches the license plan', function () {
    $premium = BillingFixtures::plan('premium', ['TRY' => ['monthly' => '3000.00']]);

    $order = $this->service->changePlan($this->subscription, $premium);
    expect($order)->not->toBeNull()->and($order->type)->toBe(OrderType::PlanChange);

    $this->scenario->succeed($this->scenario->openPayment($order), null);

    $current = $this->subscription->items()->where('kind', ItemKind::Plan->value)->where('status', ItemStatus::Active->value)->sole();
    expect($current->plan_id)->toBe($premium->id)
        ->and($current->unit_amount)->toBe('3000.0000')
        ->and($this->license->refresh()->plan_id)->toBe($premium->id);
});

it('schedules a downgrade for period end and applies it on renewal', function () {
    $basic = BillingFixtures::plan('basic', ['TRY' => ['monthly' => '400.00']]);

    expect($this->service->changePlan($this->subscription, $basic))->toBeNull();
    expect($this->license->refresh()->plan_id)->toBe($this->scenario->plan->id);

    $this->travelTo($this->subscription->current_period_end->addMinute());
    app(RenewalService::class)->run();

    expect(Order::query()->where('type', OrderType::Renewal->value)->sole()->total)->toBe('480.0000')
        ->and($this->license->refresh()->plan_id)->toBe($basic->id);
});

it('keeps the billing anchor day across short months', function () {
    $clock = new SubscriptionClock;
    $this->subscription->forceFill([
        'started_at' => CarbonImmutable::parse('2026-01-31'),
        'current_period_start' => CarbonImmutable::parse('2026-01-31'),
        'current_period_end' => CarbonImmutable::parse('2026-02-28'),
        'billing_period' => BillingPeriod::Monthly,
    ]);

    expect($clock->nextPeriodEnd($this->subscription)->toDateString())->toBe('2026-03-31');
});

it('starts a trial once per customer, tax number and expires it without payment', function () {
    $plan = BillingFixtures::plan('trialplan');
    $plan->forceFill(['trial_days' => 14])->save();
    $trials = app(TrialService::class);
    $customer = BillingFixtures::customer('TR', '9876543210', 'Deneme A.Ş.');

    $trial = $trials->start($customer, $plan, 'TRY', BillingPeriod::Monthly);

    expect($trial->status)->toBe(SubscriptionStatus::Trialing)
        ->and(License::query()->findOrFail($trial->license_id)->source->value)->toBe('trial')
        ->and(fn () => $trials->start($customer, $plan, 'TRY', BillingPeriod::Monthly))->toThrow(TrialRejected::class);

    $sameTaxId = BillingFixtures::customer('TR', '9876543210', 'Başka Ad');
    expect(fn () => $trials->start($sameTaxId, $plan, 'TRY', BillingPeriod::Monthly))->toThrow(TrialRejected::class);

    $this->travelTo($trial->trial_ends_at->addMinute());
    expect($trials->expireEnded())->toBe(1)
        ->and($trial->refresh()->status)->toBe(SubscriptionStatus::Expired);
    expect(BillingProfile::query()->whereNotNull('trial_consumed_at')->count())->toBe(1);
});

it('reminds an ending trial once with the trial-ending event, not the renewal notice', function () {
    $sent = PurchaseScenario::captureNotifications();
    $plan = BillingFixtures::plan('trialremind');
    $plan->forceFill(['trial_days' => 14])->save();
    $trials = app(TrialService::class);
    $trial = $trials->start(BillingFixtures::customer('TR', '5556667778', 'Hatırlatma A.Ş.'), $plan, 'TRY', BillingPeriod::Monthly);

    $sent->exchangeArray([]);
    $this->travelTo($trial->trial_ends_at->subDay());

    expect($trials->remindEnding())->toBe(1)->and($trials->remindEnding())->toBe(0)
        ->and($sent->getArrayCopy())->toBe(['subscription.trial_ending']);
});

it('converts a trial to a paid subscription on the same license when the order is paid', function () {
    $plan = BillingFixtures::plan('trialplan2');
    $plan->forceFill(['trial_days' => 14])->save();
    $customer = BillingFixtures::customer('TR', '5555555555', 'Dönüşüm A.Ş.');
    $trial = app(TrialService::class)->start($customer, $plan, 'TRY', BillingPeriod::Monthly);

    $this->scenario->customer = $customer;
    $order = $this->scenario->placeOrder([QuoteItem::plan($plan->id)]);
    $order->forceFill(['subscription_id' => $trial->id])->save();
    $this->scenario->succeed($this->scenario->openPayment($order), null);

    expect($trial->refresh()->status)->toBe(SubscriptionStatus::Active)
        ->and(License::query()->where('customer_id', $customer->id)->count())->toBe(1)
        ->and(License::query()->findOrFail($trial->license_id)->source->value)->toBe('purchase');
});
