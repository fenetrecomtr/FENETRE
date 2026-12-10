<?php

use App\Enums\Billing\OrderStatus;
use App\Models\Billing\Coupon;
use App\Models\Billing\CouponRedemption;
use App\Models\Billing\Invoice;
use App\Models\Billing\LedgerEntry;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Models\Billing\Subscription;
use App\Models\Billing\TaxRate;
use App\Models\User;
use App\Policies\BillingLedgerPolicy;
use App\Policies\BillingOrderPolicy;
use Illuminate\Support\Facades\Gate;

dataset('financial records', [
    'order' => fn () => Order::factory()->create(),
    'invoice' => fn () => Invoice::factory()->issuedWithLine()->create(),
    'payment' => fn () => Payment::factory()->succeeded()->create(),
    'refund' => fn () => Refund::factory()->succeeded()->create(),
    'subscription' => fn () => Subscription::factory()->create(),
    'ledger' => fn () => LedgerEntry::factory()->create(),
    'tax rate' => fn () => TaxRate::factory()->create(),
]);

it('never lets anyone, owner included, delete or restore financial records', function (Closure $make) {
    $record = $make();
    $owner = User::factory()->owner()->create();

    foreach (['delete', 'restore', 'forceDelete'] as $ability) {
        expect(Gate::forUser($owner)->allows($ability, $record))->toBeFalse("{$ability} reddedilmeliydi");
    }
})->with('financial records');

it('lets viewers read but not mutate billing records', function () {
    $viewer = User::factory()->viewer()->create();
    $order = Order::factory()->create();

    expect(Gate::forUser($viewer)->allows('viewAny', Order::class))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('view', $order))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('create', Order::class))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('update', $order))->toBeFalse();
});

it('grants admins order and invoice management but keeps ledger adjustment and tax rates owner-only', function () {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();

    expect(Gate::forUser($admin)->allows('viewAny', Order::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('adjust', LedgerEntry::class))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('adjust', LedgerEntry::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', TaxRate::class))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('create', TaxRate::class))->toBeTrue();
});

/*
| `Gate::before` Sahip'e "izin var" der; bu yüzden aşağıdaki durum kuralları (defter salt-ekleme, ödenmiş sipariş
| kilidi, kullanılmış kupon) doğrudan politika sınıfında sınanır. Ham veri bütünlüğü ayrıca model korumalarıyla sağlanır.
*/
it('keeps the ledger read-only at policy level', function () {
    $owner = User::factory()->owner()->create();
    $policy = new BillingLedgerPolicy;

    expect($policy->viewAny($owner))->toBeTrue()
        ->and($policy->create($owner))->toBeFalse()
        ->and($policy->update($owner, LedgerEntry::factory()->create()))->toBeFalse()
        ->and($policy->adjust($owner))->toBeTrue();
});

it('only allows editing or canceling orders that have not been paid', function () {
    $owner = User::factory()->owner()->create();
    $policy = new BillingOrderPolicy;
    $cart = Order::factory()->create();
    $paid = Order::factory()->status(OrderStatus::Paid)->create();

    expect($policy->update($owner, $cart))->toBeTrue()
        ->and($policy->cancel($owner, $cart))->toBeTrue()
        ->and($policy->cancel($owner, $paid))->toBeFalse()
        ->and($policy->update($owner, $paid))->toBeFalse();
});

it('lets only never-redeemed coupons be deleted', function () {
    $owner = User::factory()->owner()->create();
    $coupon = Coupon::factory()->create();

    expect(Gate::forUser($owner)->allows('delete', $coupon))->toBeTrue();

    $order = Order::factory()->create();
    (new CouponRedemption)->forceFill(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'customer_id' => $order->customer_id, 'currency' => 'TRY', 'discount_amount' => '1.0000', 'redeemed_at' => now()])->save();

    expect(Gate::forUser($owner)->allows('delete', $coupon))->toBeFalse();
});
