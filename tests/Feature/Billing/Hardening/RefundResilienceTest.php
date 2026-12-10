<?php

use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundReason;
use App\Enums\Billing\RefundStatus;
use App\Models\Billing\Refund;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Gateways\Processing\RefundSettler;
use App\Services\Billing\Refunds\AdminRefunds;
use App\Services\Billing\Refunds\RefundRejected;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;

beforeEach(function () {
    FakeGateway::reset();
    $this->scenario = new PurchaseScenario;
    PurchaseScenario::captureNotifications();
    ['payment' => $this->payment] = $this->scenario->purchase();
    $this->refunds = app(AdminRefunds::class);
});

it('keeps the refund pending when the provider times out and blocks a second refund of the same amount', function () {
    FakeGateway::$refundError = new GatewayUnavailable('timeout');

    expect(fn () => $this->refunds->refund($this->payment, '1200.0000', RefundReason::CustomerRequest, false, null))
        ->toThrow(RuntimeException::class, __('billing_panel.payments.errors.refund_unconfirmed'));

    $refund = Refund::query()->sole();
    expect($refund->status)->toBe(RefundStatus::Pending)
        ->and($this->refunds->remaining($this->payment->refresh()))->toBe('0.0000')
        ->and(Refund::query()->count())->toBe(1);

    // Sağlayıcı artık düzgün çalışsa bile ikinci iade kalan tutar sıfır olduğundan reddedilir (ağ geçidine hiç gitmez).
    FakeGateway::$refundError = null;

    expect(fn () => $this->refunds->refund($this->payment, '1200.0000', RefundReason::CustomerRequest, false, null))
        ->toThrow(RuntimeException::class, __('billing_panel.payments.errors.not_refundable'))
        ->and(Refund::query()->count())->toBe(1);
});

it('marks the refund failed only when the provider definitively rejects it', function () {
    FakeGateway::$refundError = new GatewayRejected('declined');

    expect(fn () => $this->refunds->refund($this->payment, '100.0000', RefundReason::CustomerRequest, false, null))->toThrow(RuntimeException::class);

    expect(Refund::query()->sole()->status)->toBe(RefundStatus::Failed)
        ->and($this->refunds->remaining($this->payment->refresh()))->toBe('1200.0000');
});

it('settles an unconfirmed refund when the provider confirms it later', function () {
    FakeGateway::$refundError = new GatewayUnavailable('timeout');
    try {
        $this->refunds->refund($this->payment, '1200.0000', RefundReason::CustomerRequest, false, null);
    } catch (RuntimeException) {
    }
    $refund = Refund::query()->sole();

    app(RefundSettler::class)->settle($this->payment->refresh(), 're_1', '1200.0000', RefundStatus::Succeeded, $refund->public_id);

    expect($refund->refresh()->status)->toBe(RefundStatus::Succeeded)
        ->and($refund->credit_note_id)->not->toBeNull()
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($refund->order->status)->toBe(OrderStatus::Refunded);
});

it('revives a refund wrongly recorded as failed when the provider later reports it succeeded', function () {
    $refund = new Refund;
    $refund->forceFill([
        'payment_id' => $this->payment->id, 'order_id' => $this->payment->order_id, 'amount' => '1200.0000', 'currency' => $this->payment->currency,
        'reason' => RefundReason::CustomerRequest, 'status' => RefundStatus::Failed, 'revoke_entitlements' => false,
    ])->save();

    app(RefundSettler::class)->settle($this->payment->refresh(), 're_2', '1200.0000', RefundStatus::Succeeded, $refund->public_id);

    expect($refund->refresh()->status)->toBe(RefundStatus::Succeeded)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::Refunded);
});

it('does not revive a failed refund on a failed provider report', function () {
    $refund = new Refund;
    $refund->forceFill([
        'payment_id' => $this->payment->id, 'order_id' => $this->payment->order_id, 'amount' => '100.0000', 'currency' => $this->payment->currency,
        'reason' => RefundReason::CustomerRequest, 'status' => RefundStatus::Failed, 'revoke_entitlements' => false,
    ])->save();

    app(RefundSettler::class)->settle($this->payment->refresh(), 're_3', '100.0000', RefundStatus::Failed, $refund->public_id);

    expect($refund->refresh()->status)->toBe(RefundStatus::Failed)->and($this->payment->refresh()->status)->toBe(PaymentStatus::Succeeded);
});

it('resends a stale pending refund with the same idempotency key from the reconciliation command', function () {
    FakeGateway::$refundError = new GatewayUnavailable('timeout');
    try {
        $this->refunds->refund($this->payment, '500.0000', RefundReason::CustomerRequest, false, null);
    } catch (RuntimeException) {
    }
    $refund = Refund::query()->sole();

    $this->travel(20)->minutes();
    $this->artisan('billing:reconcile-pending-payments')->assertSuccessful();

    expect(array_count_values(FakeGateway::$calls)['refund:'.$refund->public_id])->toBe(2)
        ->and($refund->refresh()->status)->toBe(RefundStatus::Succeeded)
        ->and($this->payment->refresh()->status)->toBe(PaymentStatus::PartiallyRefunded);
});

it('does not resend a pending refund younger than the reconciliation threshold', function () {
    FakeGateway::$refundError = new GatewayUnavailable('timeout');
    try {
        $this->refunds->refund($this->payment, '500.0000', RefundReason::CustomerRequest, false, null);
    } catch (RuntimeException) {
    }

    $this->artisan('billing:reconcile-pending-payments')->assertSuccessful();

    expect(Refund::query()->sole()->status)->toBe(RefundStatus::Pending);
});

it('logs why a credit note could not be issued instead of swallowing the error', function () {
    Log::spy();
    $settler = app(RefundSettler::class);
    $row = function (string $amount): Refund {
        $refund = new Refund;
        $refund->forceFill([
            'payment_id' => test()->payment->id, 'order_id' => test()->payment->order_id, 'amount' => $amount, 'currency' => test()->payment->currency,
            'reason' => RefundReason::CustomerRequest, 'status' => RefundStatus::Pending, 'revoke_entitlements' => false,
        ])->save();

        return $refund;
    };

    $settler->settle($this->payment->refresh(), 're_4', '1200.0000', RefundStatus::Succeeded, $row('1200.0000')->public_id);

    // Fatura tamamen kredilendi: ikinci iade için kredi notu kesilemez ama iade defterlenir.
    $second = $row('100.0000');
    $settler->settle($this->payment->refresh(), 're_5', '100.0000', RefundStatus::Succeeded, $second->public_id);

    expect($second->refresh()->status)->toBe(RefundStatus::Succeeded)->and($second->credit_note_id)->toBeNull();
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $message === 'billing.refund_credit_note_skipped' && $context['refund'] === $second->public_id)->once();
});

it('flags the payment for review once when a pending refund stays unconfirmed beyond the resend window', function () {
    FakeGateway::$refundError = new GatewayUnavailable('timeout');
    try {
        $this->refunds->refund($this->payment, '500.0000', RefundReason::CustomerRequest, false, null);
    } catch (RuntimeException) {
    }

    $this->travel(25)->hours();
    $this->artisan('billing:reconcile-pending-payments')->assertSuccessful();

    expect($this->payment->refresh()->needs_review)->toBeTrue()
        ->and($this->payment->review_reason)->toBe('refund_unconfirmed')
        ->and(Refund::query()->sole()->status)->toBe(RefundStatus::Pending);
});

it('only blanks the payload of events that reached a final status', function () {
    $insert = fn (string $id, string $status) => DB::table('payment_events')->insert([
        'public_id' => (string) Str::ulid(), 'gateway' => 'fake', 'provider_event_id' => $id, 'event_type' => 'x', 'status' => $status,
        'payload_hash' => str_repeat('a', 64), 'payload' => '{"a":1}', 'received_at' => now()->subYears(5), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $insert('evt_done', 'processed');
    $insert('evt_failed', 'failed');

    $this->artisan('billing:prune-events')->assertSuccessful();

    expect(DB::table('payment_events')->where('provider_event_id', 'evt_done')->value('payload'))->toBeNull()
        ->and(DB::table('payment_events')->where('provider_event_id', 'evt_failed')->value('payload'))->not->toBeNull();
});

it('rejects a provider payment without a provider reference instead of recording a manual refund', function () {
    $this->payment->forceFill(['provider_payment_ref' => null])->save();

    expect(fn () => $this->refunds->refund($this->payment->refresh(), '1.0000', RefundReason::CustomerRequest, false, null))
        ->toThrow(RefundRejected::class, __('billing_panel.payments.errors.provider_reference_missing'));

    expect(Refund::query()->where('payment_id', $this->payment->id)->count())->toBe(0);
});
