<?php

use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\CouponDuration;
use App\Enums\Billing\CouponRejection;
use App\Enums\Billing\CouponScope;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\OrderStatus;
use App\Models\Billing\Coupon;
use App\Models\Billing\Order;
use App\Services\Billing\Coupons\CouponLine;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Coupons\CouponService;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    $this->coupons = app(CouponService::class);
    $this->customer = BillingFixtures::customer();
});

function rejection(Closure $callback): ?CouponRejection
{
    try {
        $callback();
    } catch (CouponRejected $exception) {
        return $exception->reason;
    }

    return null;
}

function cartOrder(object $customer, string $currency = 'TRY'): Order
{
    return Order::factory()->create(['customer_id' => $customer->id, 'currency' => $currency]);
}

it('finds coupons case-insensitively and normalizes stored codes', function () {
    Coupon::factory()->create(['code' => ' yaz25 ']);

    expect(Coupon::query()->value('code'))->toBe('YAZ25')
        ->and($this->coupons->resolve('yaz25', 'TRY')->code)->toBe('YAZ25');
});

it('rejects unknown, inactive and out-of-window coupons', function (array $state, CouponRejection $reason) {
    Coupon::factory()->create(['code' => 'TEST'] + $state);

    expect(rejection(fn () => $this->coupons->resolve('TEST', 'TRY', $this->customer)))->toBe($reason);
})->with([
    'inactive' => [['is_active' => false], CouponRejection::Inactive],
    'not started' => [['valid_from' => now()->addDay()], CouponRejection::NotStarted],
    'expired' => [['valid_until' => now()->subDay()], CouponRejection::Expired],
]);

it('rejects an unknown code', function () {
    expect(rejection(fn () => $this->coupons->resolve('YOK', 'TRY')))->toBe(CouponRejection::NotFound);
});

it('rejects fixed coupons that have no amount for the currency', function () {
    Coupon::factory()->fixed(['TRY' => '50.00'])->create(['code' => 'SABIT']);

    expect(rejection(fn () => $this->coupons->resolve('SABIT', 'EUR')))->toBe(CouponRejection::CurrencyNotSupported)
        ->and($this->coupons->resolve('SABIT', 'TRY')->code)->toBe('SABIT');
});

it('computes percent discounts per eligible line', function () {
    $coupon = Coupon::factory()->percent('10.00')->create();

    $discounts = $this->coupons->discounts($coupon, 'TRY', [
        new CouponLine(ItemKind::Plan, 1, '100.00'),
        new CouponLine(ItemKind::Module, 2, '50.00'),
    ]);

    expect($discounts)->toBe(['10.0000', '5.0000']);
});

it('limits coupons to plans, modules or specific targets', function () {
    $lines = [new CouponLine(ItemKind::Plan, 1, '100.00'), new CouponLine(ItemKind::Module, 2, '100.00'), new CouponLine(ItemKind::Module, 3, '100.00')];

    $plansOnly = Coupon::factory()->percent('50.00')->create(['applies_to' => CouponScope::Plans]);
    $modulesOnly = Coupon::factory()->percent('50.00')->create(['applies_to' => CouponScope::Modules]);
    $specific = Coupon::factory()->percent('50.00')->create(['applies_to' => CouponScope::Specific]);
    $specific->targets()->create(['target_type' => ItemKind::Module, 'target_id' => 3]);

    expect($this->coupons->discounts($plansOnly, 'TRY', $lines))->toBe(['50.0000', '0.0000', '0.0000'])
        ->and($this->coupons->discounts($modulesOnly, 'TRY', $lines))->toBe(['0.0000', '50.0000', '50.0000'])
        ->and($this->coupons->discounts($specific, 'TRY', $lines))->toBe(['0.0000', '0.0000', '50.0000']);
});

it('throws when no line is eligible', function () {
    $coupon = Coupon::factory()->percent('10.00')->create(['applies_to' => CouponScope::Modules]);

    expect(rejection(fn () => $this->coupons->discounts($coupon, 'TRY', [new CouponLine(ItemKind::Plan, 1, '100.00')])))->toBe(CouponRejection::NotApplicable);
});

it('shares a fixed amount across lines without losing a cent and caps it at the gross total', function () {
    $coupon = Coupon::factory()->fixed(['TRY' => '30.00'])->create();
    $lines = [new CouponLine(ItemKind::Plan, 1, '100.00'), new CouponLine(ItemKind::Module, 2, '50.00')];

    expect($this->coupons->discounts($coupon, 'TRY', $lines))->toBe(['20.0000', '10.0000']);

    $big = Coupon::factory()->fixed(['TRY' => '500.00'])->create();

    expect($this->coupons->discounts($big, 'TRY', $lines))->toBe(['100.0000', '50.0000']);

    $odd = Coupon::factory()->fixed(['TRY' => '10.00'])->create();
    $thirds = $this->coupons->discounts($odd, 'TRY', [new CouponLine(ItemKind::Plan, 1, '33.33'), new CouponLine(ItemKind::Plan, 2, '33.33'), new CouponLine(ItemKind::Plan, 3, '33.34')]);

    expect(app(MoneyCalculator::class)->sum($thirds))->toBe('10.0000');
});

it('enforces the redemption limit and gives the right back on release', function () {
    $coupon = Coupon::factory()->create(['code' => 'TEK', 'max_redemptions' => 1, 'max_per_customer' => 5]);
    $other = BillingFixtures::customer();
    $first = cartOrder($this->customer);
    $second = cartOrder($other);

    $this->coupons->reserve($coupon, $first, $this->customer, '10.0000');

    expect(rejection(fn () => $this->coupons->reserve($coupon, $second, $other, '10.0000')))->toBe(CouponRejection::MaxRedemptions);

    expect($this->coupons->releaseForOrder($first))->toBe(1);

    $this->coupons->reserve($coupon, $second, $other, '10.0000');

    expect($coupon->redemptions()->whereNull('released_at')->count())->toBe(1)
        ->and($coupon->redemptions()->count())->toBe(2);
});

it('enforces the per customer limit', function () {
    $coupon = Coupon::factory()->create(['code' => 'BIR', 'max_per_customer' => 1]);

    $this->coupons->reserve($coupon, cartOrder($this->customer), $this->customer, '10.0000');

    expect(rejection(fn () => $this->coupons->resolve('BIR', 'TRY', $this->customer)))->toBe(CouponRejection::MaxPerCustomer)
        ->and($this->coupons->resolve('BIR', 'TRY', BillingFixtures::customer())->code)->toBe('BIR');
});

it('restricts first-order coupons to customers without a placed order', function () {
    Coupon::factory()->create(['code' => 'ILK', 'first_order_only' => true]);

    expect($this->coupons->resolve('ILK', 'TRY', $this->customer)->code)->toBe('ILK');

    Order::factory()->status(OrderStatus::Paid)->create(['customer_id' => $this->customer->id]);

    expect(rejection(fn () => $this->coupons->resolve('ILK', 'TRY', $this->customer)))->toBe(CouponRejection::FirstOrderOnly);
});

it('does not count canceled or expired orders as a previous order', function () {
    Coupon::factory()->create(['code' => 'ILK', 'first_order_only' => true]);
    Order::factory()->status(OrderStatus::Cancelled)->create(['customer_id' => $this->customer->id]);
    Order::factory()->status(OrderStatus::Expired)->create(['customer_id' => $this->customer->id]);

    expect($this->coupons->resolve('ILK', 'TRY', $this->customer)->code)->toBe('ILK');
});

it('derives the initial subscription coupon cycles from the duration', function () {
    expect($this->coupons->initialCycles(Coupon::factory()->make(['duration' => CouponDuration::Once])))->toBe(1)
        ->and($this->coupons->initialCycles(Coupon::factory()->make(['duration' => CouponDuration::Repeating, 'duration_cycles' => 3])))->toBe(3)
        ->and($this->coupons->initialCycles(Coupon::factory()->make(['duration' => CouponDuration::Forever])))->toBeNull();
});
