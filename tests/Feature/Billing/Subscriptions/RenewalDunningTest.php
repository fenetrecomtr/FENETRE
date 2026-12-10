<?php

use App\Enums\Billing\CancelReason;
use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\Order;
use App\Models\Billing\PaymentMethod;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Ledger\LedgerService;
use App\Services\Billing\Subscriptions\DunningService;
use App\Services\Billing\Subscriptions\RenewalService;
use App\Services\Billing\Subscriptions\SubscriptionService;
use App\Services\Licensing\EntitlementResolver;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;

beforeEach(function () {
    FakeGateway::reset();
    $this->scenario = new PurchaseScenario;
    $this->sent = PurchaseScenario::captureNotifications();
    ['subscription' => $this->subscription, 'license' => $this->license] = $this->scenario->purchase();
    $this->renewals = app(RenewalService::class);
    $this->dunning = app(DunningService::class);
});

/** Aboneliğin kayıtlı yönteminin belirtecini değiştirir (sahte sürücü sonucu belirteçten çıkar). */
function setMethodToken(string $token): void
{
    $method = PaymentMethod::query()->firstOrFail();
    $method->forceFill(['provider_method_ref' => $token, 'provider_method_hash' => PaymentMethod::hashFor($token)])->save();
}

it('issues the renewal order and invoice ahead of the period end and sends a single upcoming reminder', function () {
    $this->travelTo($this->subscription->next_invoice_at->addMinute());

    $first = $this->renewals->run();
    $second = $this->renewals->run();

    $order = Order::query()->where('type', OrderType::Renewal->value)->sole();
    expect($first['invoiced'])->toBe(1)->and($second['invoiced'])->toBe(0)
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->total)->toBe('1200.0000')
        ->and($order->invoices()->count())->toBe(1)
        ->and(array_count_values($this->sent->getArrayCopy())['subscription.renewal_upcoming'])->toBe(1);
});

it('charges the stored method at period end, advances the period and extends the entitlement', function () {
    $oldEnd = $this->subscription->current_period_end;

    $this->travelTo($oldEnd->addMinute());
    $this->renewals->run();

    $subscription = $this->subscription->refresh();
    expect($subscription->current_period_end->gt($oldEnd))->toBeTrue()
        ->and($subscription->current_period_start->equalTo($oldEnd))->toBeTrue()
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->next_invoice_at->lt($subscription->current_period_end))->toBeTrue()
        ->and($this->license->refresh()->expires_at->isSameDay($subscription->current_period_end->addDays(3)))->toBeTrue()
        ->and(Order::query()->where('type', OrderType::Renewal->value)->sole()->status)->toBe(OrderStatus::Fulfilled)
        ->and(app(LedgerService::class)->balance($this->scenario->customer, 'TRY', LedgerAccount::Receivable))->toBe('0.0000')
        ->and($this->sent->getArrayCopy())->toContain('subscription.renewed');

    // Aynı saatte tekrar çalıştırmak ikinci çekim yapmaz.
    $this->renewals->run();
    expect(Order::query()->where('type', OrderType::Renewal->value)->count())->toBe(1);
});

it('walks the full dunning chain: retries on days 1, 3, 5 and 7, final notice, suspension, cancellation', function () {
    setMethodToken('fake_fail');
    $end = $this->subscription->current_period_end;
    $this->travelTo($end->addMinute());

    $this->renewals->run();
    $subscription = $this->subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::PastDue)->and($subscription->renewal_attempts)->toBe(1);

    $retries = 0;
    foreach ([1, 3, 5, 7] as $day) {
        $this->travelTo($end->addMinute()->addDays($day)->addMinute());
        $retries += $this->dunning->run()['retried'];
    }
    expect($retries)->toBe(4)
        ->and($this->subscription->refresh()->renewal_attempts)->toBe(5);

    // Takvim tükendi: ek deneme yok, son uyarı yalnız bir kez gitti.
    // Beş başarısız deneme + bir son uyarı = tam altı bildirim; ek çalıştırma yenisini üretmez.
    $failedNotices = fn (): int => count(array_filter($this->sent->getArrayCopy(), fn ($event) => $event === 'subscription.renewal_failed'));
    $this->dunning->run();
    expect($failedNotices())->toBe(6)
        ->and(FakeGateway::$calls)->toHaveCount(5);

    $this->dunning->run();
    expect($failedNotices())->toBe(6);

    $this->travelTo($end->addDays(15));
    $this->dunning->run();
    expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Unpaid);

    // Yetki ödenmiş dönem + tolerans sonunda düşmüştür; yeni uzatma yapılmadı.
    expect($this->license->refresh()->expires_at->lt(now()))->toBeTrue();

    $this->travelTo($end->addDays(31));
    $this->dunning->run();
    expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Cancelled)
        ->and($this->subscription->cancel_reason)->toBe(CancelReason::NonPayment);
});

it('does not retry a permanent decline such as an expired card', function () {
    setMethodToken('fake_expired');
    $end = $this->subscription->current_period_end;
    $this->travelTo($end->addMinute());
    $this->renewals->run();

    $this->travelTo($end->addDays(2));
    $result = $this->dunning->run();

    expect($result['retried'])->toBe(0)
        ->and($this->subscription->refresh()->last_failure_code)->toBe('card_expired')
        ->and(FakeGateway::$calls)->toHaveCount(1);
});

it('reactivates a past due subscription and reopens the entitlement when a later payment succeeds', function () {
    setMethodToken('fake_fail');
    $end = $this->subscription->current_period_end;
    $this->travelTo($end->addMinute());
    $this->renewals->run();
    expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::PastDue);

    setMethodToken('fake_ok');
    $this->travelTo($end->addDays(1)->addMinute());
    $this->dunning->run();

    $subscription = $this->subscription->refresh();
    expect($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->renewal_attempts)->toBe(0)
        ->and($subscription->past_due_since)->toBeNull()
        ->and($subscription->current_period_end->gt($end))->toBeTrue();
});

it('marks a send-invoice subscription past due without charging when no stored method exists', function () {
    $this->subscription->forceFill(['collection_method' => 'send_invoice', 'default_payment_method_id' => null])->save();
    $this->travelTo($this->subscription->current_period_end->addMinute());

    $result = $this->renewals->run();

    expect($result['past_due'])->toBe(1)
        ->and($this->subscription->refresh()->status)->toBe(SubscriptionStatus::PastDue)
        ->and(FakeGateway::$calls)->toBe([]);
});

it('ends a subscription at period end when cancellation was requested and never renews it', function () {
    app(SubscriptionService::class)->cancel($this->subscription, CancelReason::CustomerRequest);
    expect($this->subscription->refresh()->cancel_at_period_end)->toBeTrue()->and($this->subscription->next_invoice_at)->toBeNull();

    $this->travelTo($this->subscription->current_period_end->addMinute());
    $this->renewals->run();

    expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Expired)
        ->and(Order::query()->where('type', OrderType::Renewal->value)->count())->toBe(0)
        ->and(app(EntitlementResolver::class)->keysFor($this->license->refresh()))->toBe([]);
});

it('lets a customer resume a subscription that was set to cancel at period end', function () {
    $service = app(SubscriptionService::class);
    $service->cancel($this->subscription, CancelReason::CustomerRequest);
    $service->resume($this->subscription->refresh());

    expect($this->subscription->refresh()->cancel_at_period_end)->toBeFalse()->and($this->subscription->next_invoice_at)->not->toBeNull();
});

it('keeps the frozen unit price when the catalog price changes before the renewal', function () {
    $this->scenario->plan->prices()->where('currency', 'TRY')->where('billing_period', 'monthly')->update(['amount' => '5000.00']);
    $this->travelTo($this->subscription->next_invoice_at->addMinute());

    $this->renewals->run();

    expect(Order::query()->where('type', OrderType::Renewal->value)->sole()->total)->toBe('1200.0000');
});

it('records a failed 3-D Secure charge as requires action and counts it toward dunning', function () {
    setMethodToken('fake_3ds');
    $this->travelTo($this->subscription->current_period_end->addMinute());

    $this->renewals->run();

    $payment = Order::query()->where('type', OrderType::Renewal->value)->sole()->payments()->sole();
    expect($payment->status)->toBe(PaymentStatus::RequiresAction)
        ->and($payment->kind)->toBe(PaymentKind::RenewalAuto)
        ->and($this->subscription->refresh()->status)->toBe(SubscriptionStatus::PastDue);
});

it('does not suspend or cancel a subscription that was paid after the batch was selected', function () {
    setMethodToken('fake_fail');
    $end = $this->subscription->current_period_end;
    $this->travelTo($end->addMinute());
    $this->renewals->run();

    // Parça yüklendi (bayat model: past_due), sonra başarılı ödeme aboneliği yeniden etkin yaptı.
    $stale = $this->subscription->refresh();
    expect($stale->status)->toBe(SubscriptionStatus::PastDue);
    DB::table('subscriptions')->where('id', $stale->id)
        ->update(['status' => SubscriptionStatus::Active->value, 'past_due_since' => null, 'renewal_attempts' => 0]);

    $now = $end->addDays(40);
    $result = ['retried' => 0, 'suspended' => 0, 'cancelled' => 0, 'notices' => 0];
    $process = new ReflectionMethod(DunningService::class, 'process');
    $process->invokeArgs($this->dunning, [$stale, $now, [1, 3, 5, 7], &$result]);

    expect($result['cancelled'])->toBe(0)->and($result['suspended'])->toBe(0)
        ->and($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Active);
});
