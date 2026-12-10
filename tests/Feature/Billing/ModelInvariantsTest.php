<?php

use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\SubscriptionStatus;
use App\Models\Billing\BillingProfile;
use App\Models\Billing\Coupon;
use App\Models\Billing\CouponRedemption;
use App\Models\Billing\Exceptions\ImmutableRecord;
use App\Models\Billing\Invoice;
use App\Models\Billing\LedgerEntry;
use App\Models\Billing\Order;
use App\Models\Billing\OrderItem;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentMethod;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\License;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Billing\BillingFixtures;

it('has no soft deletes on financial records', function (string $model) {
    expect(class_uses_recursive($model))->not->toContain(SoftDeletes::class);
})->with([Order::class, Invoice::class, Payment::class, Subscription::class, SubscriptionItem::class, LedgerEntry::class]);

it('refuses deletion of financial records', function () {
    $order = Order::factory()->create();
    $payment = Payment::factory()->create(['order_id' => $order->id]);

    expect(fn () => $order->delete())->toThrow(ImmutableRecord::class)
        ->and(fn () => $payment->delete())->toThrow(ImmutableRecord::class);
});

it('only lets cart orders change their items', function () {
    $order = Order::factory()->create();
    $item = OrderItem::factory()->create(['order_id' => $order->id]);

    $item->forceFill(['quantity' => 2])->save();
    expect($item->fresh()->quantity)->toBe(2);

    $order->forceFill(['status' => OrderStatus::Pending, 'number' => 'ORD-2026-000001'])->save();

    expect(fn () => $item->fresh()->forceFill(['quantity' => 3])->save())->toThrow(ImmutableRecord::class);
});

it('locks payment amount and order after creation but allows status progress', function () {
    $payment = Payment::factory()->create();

    expect(fn () => $payment->fresh()->forceFill(['amount' => '1.0000'])->save())->toThrow(ImmutableRecord::class)
        ->and(fn () => $payment->fresh()->forceFill(['order_id' => Order::factory()->create()->id])->save())->toThrow(ImmutableRecord::class);

    $payment->forceFill(['status' => PaymentStatus::Succeeded])->save();
    expect($payment->fresh()->status)->toBe(PaymentStatus::Succeeded);
});

it('rejects illegal invoice status transitions', function () {
    $invoice = Invoice::factory()->issuedWithLine()->create();

    expect(fn () => $invoice->forceFill(['status' => InvoiceStatus::Draft])->save())->toThrow(ImmutableRecord::class);

    $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => now()])->save();

    expect(fn () => $invoice->forceFill(['status' => InvoiceStatus::Void])->save())->toThrow(ImmutableRecord::class);
});

it('does not allow editing an issued invoice draft fields', function () {
    $invoice = Invoice::factory()->issuedWithLine('INV-2026-000009')->create();

    expect(fn () => $invoice->forceFill(['total' => '1.0000'])->save())->toThrow(ImmutableRecord::class)
        ->and(fn () => $invoice->forceFill(['number' => 'INV-2026-000010'])->save())->toThrow(ImmutableRecord::class);
});

it('keeps invoice numbers unique at the database level', function () {
    Invoice::factory()->issuedWithLine('INV-2026-000001')->create();

    expect(fn () => Invoice::factory()->issuedWithLine('INV-2026-000001')->create())->toThrow(UniqueConstraintViolationException::class);
});

it('allows one live subscription per license, but a new one once the previous ended', function () {
    $license = License::factory()->create()->id;
    Subscription::factory()->create(['license_id' => $license]);

    expect(fn () => Subscription::factory()->create(['license_id' => $license]))->toThrow(UniqueConstraintViolationException::class);

    Subscription::query()->where('license_id', $license)->update(['status' => SubscriptionStatus::Cancelled]);

    expect(Subscription::factory()->create(['license_id' => $license]))->toBeInstanceOf(Subscription::class);
});

it('allows one default payment method per customer', function () {
    $customer = BillingFixtures::customer();

    PaymentMethod::factory()->default()->create(['customer_id' => $customer->id]);

    expect(fn () => PaymentMethod::factory()->default()->create(['customer_id' => $customer->id]))->toThrow(UniqueConstraintViolationException::class);
});

it('encrypts the stored payment token and hides it from serialization', function () {
    $method = PaymentMethod::factory()->create(['provider_method_ref' => 'tok_secret_value']);

    $raw = DB::table('payment_methods')->where('id', $method->id)->value('provider_method_ref');

    expect($raw)->not->toContain('tok_secret_value')
        ->and($method->fresh()->provider_method_ref)->toBe('tok_secret_value')
        ->and($method->toArray())->not->toHaveKey('provider_method_ref');
});

it('normalizes coupon codes and allows only release on redemptions', function () {
    $coupon = Coupon::factory()->create(['code' => ' a b ']);
    $order = Order::factory()->create();
    $redemption = (new CouponRedemption)->forceFill(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'customer_id' => $order->customer_id, 'currency' => 'TRY', 'discount_amount' => '1.0000', 'redeemed_at' => now()]);
    $redemption->save();

    expect($coupon->code)->toBe('A B');

    $redemption->forceFill(['released_at' => now()])->save();

    expect(fn () => $redemption->fresh()->forceFill(['discount_amount' => '9.0000'])->save())->toThrow(ImmutableRecord::class)
        ->and(fn () => $redemption->fresh()->delete())->toThrow(ImmutableRecord::class);
});

it('stores a billing profile per customer', function () {
    $profile = BillingProfile::factory()->domesticBusiness()->create();

    expect($profile->customer_id)->not->toBeNull()
        ->and($profile->tax_id)->toBe('1234567890');
});
