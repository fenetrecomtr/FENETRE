<?php

use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentStatus;
use App\Filament\Resources\Billing\Orders\Pages\ViewOrder;
use App\Jobs\Billing\FulfillOrder;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Subscription;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Services\Billing\Checkout\PaymentSessionOpener;
use App\Services\Billing\Fulfillment\FulfillmentService;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\Processing\PaymentProcessor;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Portal\PortalSubscriptionCards;
use App\Services\Billing\Pricing\ProrationWindow;
use App\Services\Billing\Pricing\QuoteItem;
use App\Services\Billing\Subscriptions\PlanItems;
use App\Services\Billing\Subscriptions\RenewalService;
use App\Services\Billing\Subscriptions\SubscriptionChangeRejected;
use App\Services\Billing\Subscriptions\SubscriptionService;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;

require_once __DIR__.'/PlanChangeHelpers.php';

/*
| Plan değişikliği: bugünkü tutar yürürlükteki kalemlerden, sonraki dönem ayrıca hesaplanır; art arda değişikliklerde
| karşılaştırma hep yürürlükteki planladır. Portalda değişiklik betiksiz onay adımından geçer.
*/

beforeEach(function () {
    FakeGateway::reset();
    PurchaseScenario::captureNotifications();
    config(['billing.oss.enabled' => false, 'billing.seller_country' => 'TR']);
    $scenario = new PurchaseScenario;
    $scenario->plan->forceFill(['is_purchasable' => true])->save();
    ['subscription' => $this->subscription] = $scenario->purchase();
    $this->pro = $scenario->plan;
    $this->customer = $scenario->customer->refresh();

    foreach (['business' => '2000.00', 'starter' => '500.00', 'middle' => '800.00'] as $code => $amount) {
        $this->{$code} = BillingFixtures::plan($code, ['TRY' => ['monthly' => $amount]]);
        $this->{$code}->setTranslation('name', 'en', ucfirst($code))->forceFill(['is_purchasable' => true])->save();
    }

    RateLimiter::clear('billing-plan-change:'.$this->customer->id);
    $this->customer->forceFill(['locale' => 'en'])->save();
    app()->setLocale('en');
    Accounts::actingAsCustomer($this->customer);
});

/** @return array<string, mixed> */
function planCard(): array
{
    return app(PortalSubscriptionCards::class)->live(test()->customer->refresh())[0];
}

/** Sonraki dönemde faturalanacak plan kalemleri: plan kodu => birim tutar. */
function billedPlans(Subscription $subscription): array
{
    return $subscription->items()->with('plan')->where('kind', 'plan')->where('status', ItemStatus::Active->value)->get()
        ->mapWithKeys(fn ($item): array => [$item->plan->code => $item->unit_amount])->all();
}

it('shows what is billed today and the scheduled plan on a separate dated line', function () {
    $before = planCard();

    app(SubscriptionService::class)->changePlan($this->subscription, $this->starter);
    $card = planCard();

    expect($card['plan'])->toBe($before['plan'])
        ->and($card['amount'])->toBe($before['amount'])
        ->and($before['upcoming'])->toBeNull()
        ->and($card['upcoming']['plan'])->toBe($this->starter->name)
        ->and($card['upcoming']['amount'])->toContain('500')->not->toContain('1,500');

    $this->get(Accounts::area('subscription', 'en'))->assertOk()
        ->assertSee(__('site_customer_area.subscription.upcoming', $card['upcoming'], 'en'));
});

it('replaces the scheduled plan on a second change and compares with the plan in effect', function () {
    $service = app(SubscriptionService::class);

    $service->changePlan($this->subscription, $this->starter);
    expect($service->changePlan($this->subscription->refresh(), $this->middle))->toBeNull()
        ->and(billedPlans($this->subscription))->toBe(['middle' => '800.0000'])
        ->and(Order::query()->where('type', OrderType::PlanChange->value)->count())->toBe(0)
        ->and(planCard()['amount'])->toContain('1,000');

    // Yükseltme farkı planlanan (800) ile değil yürürlükteki (1000) planla hesaplanır.
    $change = $service->previewPlanChange($this->subscription->refresh(), $this->business);
    expect($change->upgrade)->toBeTrue()->and($change->difference)->toBe('1000.0000');
});

it('returns to the plan in effect when it is chosen again', function () {
    $service = app(SubscriptionService::class);
    $service->changePlan($this->subscription, $this->starter);

    $service->changePlan($this->subscription->refresh(), $this->pro);

    expect(billedPlans($this->subscription))->toBe(['pro' => '1000.0000'])
        ->and(planCard()['upcoming'])->toBeNull();
});

it('bills only the last chosen plan at renewal, also when the renewal was already prepared', function () {
    $service = app(SubscriptionService::class);
    $service->changePlan($this->subscription, $this->starter);
    $renewals = app(RenewalService::class);
    CarbonImmutable::setTestNow($this->subscription->refresh()->current_period_end->subDays(2));

    $stale = $renewals->prepare($this->subscription);
    $service->changePlan($this->subscription->refresh(), $this->middle);
    $renewals->run();
    $fresh = Order::query()->where('type', OrderType::Renewal->value)->latest('id')->first();

    expect($stale->refresh()->status->value)->toBe('cancelled')
        ->and($fresh->id)->not->toBe($stale->id)
        ->and($fresh->items()->count())->toBe(1)
        ->and($fresh->subtotal)->toBe('800.0000');

    CarbonImmutable::setTestNow();
});

it('changes nothing until the confirmation page is submitted', function () {
    $url = Accounts::area('plan', 'en');

    $this->post($url, ['subscription' => $this->subscription->public_id, 'plan' => 'starter'])->assertOk()
        ->assertSee('name="confirm" value="1"', false)
        ->assertSee(__('site_customer_area.plan_confirm.new', [], 'en'))
        ->assertSee($this->starter->name);

    expect(billedPlans($this->subscription))->toBe(['pro' => '1000.0000']);

    confirmPlanChange($url, $this->subscription->public_id, 'starter')->assertRedirect()->assertSessionHas('notice');

    expect(billedPlans($this->subscription))->toBe(['starter' => '500.0000']);
});

it('shows the amount due for an upgrade without going to the provider and asks again if it changed', function () {
    $url = Accounts::area('plan', 'en');
    $payload = ['subscription' => $this->subscription->public_id, 'plan' => 'business'];

    $this->post($url, $payload)->assertOk()->assertSee(__('site_customer_area.plan_confirm.due', [], 'en'));
    $this->post($url, $payload + ['confirm' => '1', 'expected' => '1.0000'])->assertOk()
        ->assertSee(__('site_customer_area.plan_confirm.changed', [], 'en'));

    expect(Order::query()->where('type', OrderType::PlanChange->value)->count())->toBe(0);
});

function enterprisePlan(): Plan
{
    $plan = BillingFixtures::plan('enterprise', ['TRY' => ['monthly' => '3000.00']]);
    $plan->forceFill(['is_purchasable' => true])->save();

    return $plan;
}

/** Abonelikte bugün ücretlendirilen plan kalemi: [plan kodu, birim tutar]. */
function currentPlan(Subscription $subscription): array
{
    $item = PlanItems::effective($subscription->items()->with('plan')->get(), now());

    return [$item->plan->code, $item->unit_amount];
}

/** Sağlayıcıda siparişin açık oturumunu "ödendi" yapar ve bildirimi işletir. */
function payAtProvider(string $sessionReference): void
{
    FakeGateway::settle($sessionReference, PaymentStatus::Succeeded);
    $payment = Payment::query()->where('provider_session_ref', $sessionReference)->firstOrFail();

    // Webhook yolu: iptal edilmiş denemenin geç ödemesi de uygulanır.
    app(PaymentProcessor::class)->apply($payment, app(GatewayRouter::class)->forKey($payment->gateway)->retrievePayment($sessionReference));
}

it('keeps a single payable upgrade order when the change is confirmed twice', function (string $first, string $second) {
    $this->enterprise = enterprisePlan();
    $service = app(SubscriptionService::class);
    $old = $service->changePlan($this->subscription, $this->{$first});
    $oldSession = app(PaymentSessionOpener::class)->open($old)->providerSessionReference;

    $new = $service->changePlan($this->subscription->refresh(), $this->{$second});

    expect($old->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($new->status)->toBe(OrderStatus::Pending)
        ->and(FakeGateway::$calls)->toContain('cancel:'.$oldSession)
        ->and(Order::query()->where('type', OrderType::PlanChange->value)->where('status', OrderStatus::Pending->value)->count())->toBe(1);

    payAtProvider(app(PaymentSessionOpener::class)->open($new)->providerSessionReference);
    $price = PlanPrice::query()->where('plan_id', $this->{$second}->id)->value('amount');

    expect($new->refresh()->status)->toBe(OrderStatus::Fulfilled)
        ->and(currentPlan($this->subscription))->toBe([$second, $price]);
})->with([
    'same target' => ['business', 'business'],
    'different targets' => ['business', 'enterprise'],
    'back to the cheaper upgrade' => ['enterprise', 'business'],
]);

it('flags a late payment of a replaced upgrade without touching the entitlement or the unit price', function () {
    $this->enterprise = enterprisePlan();
    $service = app(SubscriptionService::class);
    $old = $service->changePlan($this->subscription, $this->business);
    $oldSession = app(PaymentSessionOpener::class)->open($old)->providerSessionReference;
    $new = $service->changePlan($this->subscription->refresh(), $this->enterprise);
    payAtProvider(app(PaymentSessionOpener::class)->open($new)->providerSessionReference);

    payAtProvider($oldSession);

    $late = Payment::query()->where('provider_session_ref', $oldSession)->firstOrFail();
    expect($late->needs_review)->toBeTrue()
        ->and($late->review_reason)->toBe('late_payment_on_cancelled_order')
        ->and($old->refresh()->status)->toBe(OrderStatus::Cancelled)
        ->and(currentPlan($this->subscription))->toBe(['enterprise', '3000.0000']);

    // Sonraki dönem yenilemesi de yalnız güncel birim fiyattan kesilir.
    $renewal = app(RenewalService::class)->prepare($this->subscription->refresh());
    expect($renewal->subtotal)->toBe('3000.0000');
});

it('never adds the difference of an outdated upgrade order on top of a newer plan', function () {
    $this->enterprise = enterprisePlan();
    Queue::fake([FulfillOrder::class]);
    $service = app(SubscriptionService::class);
    $first = $service->changePlan($this->subscription, $this->business);
    // Kapatma kuralından önce açılmış ikinci bir sipariş (eski veri): doğrudan yerleştirilir.
    $second = app(OrderService::class)->place(new PlaceOrderRequest(
        $this->subscription->customer, 'TRY', $this->subscription->billing_period, [QuoteItem::plan($this->enterprise->id, '2000.0000')],
        OrderType::PlanChange, OrderSource::Checkout, null, $this->subscription,
        new ProrationWindow($this->subscription->current_period_start, $this->subscription->current_period_end, CarbonImmutable::now()),
    ));

    foreach ([$first, $second] as $order) {
        payAtProvider(app(PaymentSessionOpener::class)->open($order)->providerSessionReference);
        $this->travel(1)->minutes();
    }

    app(FulfillmentService::class)->fulfill($first);
    $this->travel(1)->minutes();
    app(FulfillmentService::class)->fulfill($second);
    app(FulfillmentService::class)->fulfill($second);

    $held = $second->payments()->firstOrFail();
    expect(currentPlan($this->subscription))->toBe(['business', '2000.0000'])
        ->and($second->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($held->needs_review)->toBeTrue()
        ->and($held->review_reason)->toBe('stale_plan_change');
});

it('refuses a new choice while a paid upgrade is still being processed', function () {
    $this->enterprise = enterprisePlan();
    Queue::fake([FulfillOrder::class]);
    $service = app(SubscriptionService::class);
    $order = $service->changePlan($this->subscription, $this->business);
    payAtProvider(app(PaymentSessionOpener::class)->open($order)->providerSessionReference);

    expect(fn () => $service->changePlan($this->subscription->refresh(), $this->enterprise))
        ->toThrow(SubscriptionChangeRejected::class, __('site_customer_area.errors.upgrade_paid'));
    expect(Order::query()->where('type', OrderType::PlanChange->value)->count())->toBe(1);
});

it('does not open a second upgrade while the earlier provider session cannot be closed', function () {
    $this->enterprise = enterprisePlan();
    $service = app(SubscriptionService::class);
    $old = $service->changePlan($this->subscription, $this->business);
    app(PaymentSessionOpener::class)->open($old);
    // Sağlayıcının tanımadığı oturum: durum okunamaz, kapatılamaz.
    $old->payments()->firstOrFail()->forceFill(['provider_session_ref' => 'unreachable'])->save();

    expect(fn () => $service->changePlan($this->subscription->refresh(), $this->enterprise))
        ->toThrow(SubscriptionChangeRejected::class, __('billing_checkout.errors.gateway_unavailable'));
    expect($old->refresh()->status)->toBe(OrderStatus::Pending)
        ->and(Order::query()->where('type', OrderType::PlanChange->value)->count())->toBe(1);
});

it('shows the review state, not success, when re-fulfilling an outdated upgrade payment', function (string $locale) {
    $this->enterprise = enterprisePlan();
    Queue::fake([FulfillOrder::class]);
    $first = app(SubscriptionService::class)->changePlan($this->subscription, $this->business);
    $second = app(OrderService::class)->place(new PlaceOrderRequest(
        $this->subscription->customer, 'TRY', $this->subscription->billing_period, [QuoteItem::plan($this->enterprise->id, '2000.0000')],
        OrderType::PlanChange, OrderSource::Checkout, null, $this->subscription,
        new ProrationWindow($this->subscription->current_period_start, $this->subscription->current_period_end, CarbonImmutable::now()),
    ));

    foreach ([$first, $second] as $order) {
        payAtProvider(app(PaymentSessionOpener::class)->open($order)->providerSessionReference);
        $this->travel(1)->minutes();
    }

    app(FulfillmentService::class)->fulfill($first);
    $this->travel(1)->minutes();
    $this->actingAs(User::factory()->owner()->create());
    app()->setLocale($locale);

    Livewire::test(ViewOrder::class, ['record' => $second->public_id])
        ->callAction('refulfillOrder')
        ->assertNotified(
            Notification::make()->warning()->persistent()
                ->title(__('billing_panel.orders.notifications.refulfill_held'))
                ->body(__('billing_panel.orders.notifications.refulfill_held_body')),
        );

    expect($second->refresh()->status)->toBe(OrderStatus::Paid)
        ->and($second->payments()->firstOrFail()->review_reason)->toBe('stale_plan_change')
        ->and(Activity::query()->where('log_name', 'billing')->where('subject_id', $second->id)->pluck('event')->all())
        ->toContain('order_refulfill_held')->not->toContain('order_refulfilled')
        ->and(__('billing_panel.orders.notifications.refulfill_held'))->not->toStartWith('billing_panel.');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('warns instead of promising fulfilment when a manual payment lands on an outdated upgrade order', function (bool $queued) {
    $this->enterprise = enterprisePlan();
    $first = app(SubscriptionService::class)->changePlan($this->subscription, $this->business);
    $second = app(OrderService::class)->place(new PlaceOrderRequest(
        $this->subscription->customer, 'TRY', $this->subscription->billing_period, [QuoteItem::plan($this->enterprise->id, '2000.0000')],
        OrderType::PlanChange, OrderSource::Checkout, null, $this->subscription,
        new ProrationWindow($this->subscription->current_period_start, $this->subscription->current_period_end, CarbonImmutable::now()),
    ));
    $this->travel(1)->minutes();
    $reference = app(PaymentSessionOpener::class)->open($first)->providerSessionReference;
    payAtProvider($reference);
    app(FulfillmentService::class)->fulfill($first->refresh());
    $this->travel(1)->minutes();

    if ($queued) {
        Queue::fake([FulfillOrder::class]);
    }

    $this->actingAs(User::factory()->owner()->create());
    session(['sudo_confirmed_at' => now()->timestamp]);

    Livewire::test(ViewOrder::class, ['record' => $second->public_id])
        ->callAction('manualPayment', data: ['reference' => 'DEKONT-STALE'])
        ->assertHasNoActionErrors()
        ->assertNotified(
            Notification::make()->warning()->persistent()
                ->title(__('billing_panel.orders.notifications.refulfill_held'))
                ->body(__('billing_panel.orders.notifications.refulfill_held_body')),
        );

    expect($second->refresh()->fulfilled_at)->toBeNull()
        ->and(billedPlans($this->subscription->refresh()))->toBe(['business' => '2000.0000']);
})->with(['fulfilled in the request' => false, 'fulfilment still queued' => true]);
