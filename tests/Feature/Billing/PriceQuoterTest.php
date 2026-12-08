<?php

use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\TaxBlockReason;
use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Enums\Billing\TaxTreatment;
use App\Enums\BillingPeriod;
use App\Models\Billing\Coupon;
use App\Models\Billing\ExchangeRate;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Pricing\PriceQuoter;
use App\Services\Billing\Pricing\PriceUnavailable;
use App\Services\Billing\Pricing\ProrationWindow;
use App\Services\Billing\Pricing\QuoteItem;
use App\Services\Billing\Pricing\QuoteRequest;
use App\Services\Billing\Tax\TaxContext;
use Carbon\CarbonImmutable;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    $this->quoter = app(PriceQuoter::class);
    config(['billing.reporting_currency' => 'EUR', 'billing.oss.enabled' => false]);
    BillingFixtures::taxRate('TR', '20.0000');
    $this->plan = BillingFixtures::plan();
    $this->module = BillingFixtures::module();
});

function domesticTax(): TaxContext
{
    return new TaxContext('TR', 'TR', TaxIdType::TrVkn, TaxIdStatus::Valid, true, CarbonImmutable::now());
}

function quoteRequest(array $items, string $currency = 'TRY', BillingPeriod $period = BillingPeriod::Monthly, ?TaxContext $tax = null, ?string $coupon = null, ?ProrationWindow $proration = null): QuoteRequest
{
    return new QuoteRequest($currency, $period, $items, $tax ?? domesticTax(), 'tr', $coupon, null, $proration);
}

it('prices a plan and a module with domestic VAT', function () {
    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id), QuoteItem::module($this->module->id)]));

    expect($quote->subtotal)->toBe('1200.0000')
        ->and($quote->discountTotal)->toBe('0.0000')
        ->and($quote->taxTotal)->toBe('240.0000')
        ->and($quote->total)->toBe('1440.0000')
        ->and($quote->tax->treatment)->toBe(TaxTreatment::DomesticVat)
        ->and($quote->lines)->toHaveCount(2)
        ->and($quote->lines[0]->description)->toBe('Profesyonel')
        ->and($quote->lines[0]->kind)->toBe(ItemKind::Plan)
        ->and($quote->lines[1]->total)->toBe('240.0000')
        ->and($quote->freeUntilRenewal)->toBeFalse();
});

it('uses the yearly price when the period is yearly', function () {
    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id)], period: BillingPeriod::Yearly));

    expect($quote->subtotal)->toBe('10000.0000')->and($quote->total)->toBe('12000.0000');
});

it('refuses to sell what has no price row in the currency and period', function (Closure $request) {
    expect(fn () => $this->quoter->quote($request()))->toThrow(PriceUnavailable::class);
})->with([
    'currency without price' => [fn () => quoteRequest([QuoteItem::plan(test()->plan->id)], 'USD')],
    'period without price' => [fn () => quoteRequest([QuoteItem::module(test()->module->id)], period: BillingPeriod::Yearly)],
    'module without eur price' => [fn () => quoteRequest([QuoteItem::module(test()->module->id)], 'EUR')],
    'unknown plan' => [fn () => quoteRequest([QuoteItem::plan(999999)])],
]);

it('refuses inactive catalog items', function () {
    $inactive = BillingFixtures::plan('gizli', ['TRY' => ['monthly' => '10.00']], active: false);

    expect(fn () => $this->quoter->quote(quoteRequest([QuoteItem::plan($inactive->id)])))->toThrow(PriceUnavailable::class);
});

it('rejects empty and duplicate item lists', function () {
    expect(fn () => $this->quoter->quote(quoteRequest([])))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id), QuoteItem::plan($this->plan->id)])))->toThrow(InvalidArgumentException::class);
});

it('applies a percent coupon before tax', function () {
    Coupon::factory()->percent('10.00')->create(['code' => 'YUZDE10']);

    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id), QuoteItem::module($this->module->id)], coupon: 'yuzde10'));

    expect($quote->discountTotal)->toBe('120.0000')
        ->and($quote->taxTotal)->toBe('216.0000')
        ->and($quote->total)->toBe('1296.0000')
        ->and($quote->lines[0]->discountAmount)->toBe('100.0000')
        ->and($quote->lines[0]->netAmount)->toBe('900.0000')
        ->and($quote->coupon?->code)->toBe('YUZDE10');
});

it('shares a fixed coupon across lines to the cent', function () {
    Coupon::factory()->fixed(['TRY' => '100.00'])->create(['code' => 'SABIT100']);

    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id), QuoteItem::module($this->module->id)], coupon: 'SABIT100'));

    expect([$quote->lines[0]->discountAmount, $quote->lines[1]->discountAmount])->toBe(['83.3300', '16.6700'])
        ->and($quote->discountTotal)->toBe('100.0000')
        ->and($quote->total)->toBe('1320.0000');
});

it('fails the whole quote when the coupon cannot be applied', function () {
    expect(fn () => $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id)], coupon: 'YOKKOD')))->toThrow(CouponRejected::class);
});

it('keeps line totals consistent with document totals under rounding', function () {
    $odd = BillingFixtures::module('odd', ['TRY' => ['monthly' => '0.33']]);
    $odd2 = BillingFixtures::module('odd2', ['TRY' => ['monthly' => '0.33']]);
    $odd3 = BillingFixtures::module('odd3', ['TRY' => ['monthly' => '0.34']]);

    $quote = $this->quoter->quote(quoteRequest([QuoteItem::module($odd->id), QuoteItem::module($odd2->id), QuoteItem::module($odd3->id)]));

    expect($quote->taxTotal)->toBe('0.2000')
        ->and(array_map(fn ($line) => $line->taxAmount, $quote->lines))->toBe(['0.0700', '0.0700', '0.0600'])
        ->and($quote->total)->toBe('1.2000');
});

it('does not charge tax on reverse-charge or export sales', function () {
    $context = new TaxContext('TR', 'DE', TaxIdType::EuVat, TaxIdStatus::Valid, true, CarbonImmutable::now());

    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id)], 'EUR', tax: $context));

    expect($quote->tax->treatment)->toBe(TaxTreatment::ReverseCharge)
        ->and($quote->taxTotal)->toBe('0.0000')
        ->and($quote->total)->toBe('30.0000');
});

it('returns blocked tax decisions with zero tax so the caller can refuse the sale', function () {
    $context = new TaxContext('TR', 'DE', TaxIdType::None, TaxIdStatus::Unchecked, false, CarbonImmutable::now());

    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id)], 'EUR', tax: $context));

    expect($quote->tax->isBlocked())->toBeTrue()
        ->and($quote->tax->blockReason)->toBe(TaxBlockReason::OssDisabled)
        ->and($quote->taxTotal)->toBe('0.0000');
});

it('prefers a frozen unit price over the catalog price', function () {
    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id, '900.00')]));

    expect($quote->lines[0]->unitAmount)->toBe('900.0000')->and($quote->subtotal)->toBe('900.0000');
});

it('prorates items added in the middle of a period', function () {
    $window = new ProrationWindow(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-31'), CarbonImmutable::parse('2026-01-16'));

    $quote = $this->quoter->quote(quoteRequest([QuoteItem::module($this->module->id)], proration: $window));
    $line = $quote->lines[0];

    expect($line->unitAmount)->toBe('200.0000')
        ->and($line->grossAmount)->toBe('100.0000')
        ->and($line->prorationDays)->toBe(15)
        ->and($line->prorationTotalDays)->toBe(30)
        ->and($quote->subtotal)->toBe('100.0000')
        ->and($quote->total)->toBe('120.0000');
});

it('turns a negligible prorated amount into a free-until-renewal order', function () {
    $cheap = BillingFixtures::module('cheap', ['TRY' => ['monthly' => '10.00']]);
    $window = new ProrationWindow(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-01-31'), CarbonImmutable::parse('2026-01-30 12:00'));

    $quote = $this->quoter->quote(quoteRequest([QuoteItem::module($cheap->id)], proration: $window));

    expect($quote->freeUntilRenewal)->toBeTrue()
        ->and($quote->subtotal)->toBe('0.0000')
        ->and($quote->total)->toBe('0.0000');
});

it('adds a reporting currency snapshot when a rate exists', function () {
    ExchangeRate::factory()->pair('EUR', 'TRY', '40.00000000')->create();

    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id), QuoteItem::module($this->module->id)]));

    expect($quote->reportingCurrency)->toBe('EUR')
        ->and($quote->fxRate)->toBe('0.02500000')
        ->and($quote->reportingTotal)->toBe('36.0000');
});

it('leaves reporting fields empty when no rate is available', function () {
    $quote = $this->quoter->quote(quoteRequest([QuoteItem::plan($this->plan->id)]));

    expect($quote->reportingCurrency)->toBeNull()->and($quote->fxRate)->toBeNull()->and($quote->reportingTotal)->toBeNull();
});

it('renews a subscription at frozen prices, not catalog prices', function () {
    $subscription = Subscription::factory()->create();
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'kind' => ItemKind::Plan, 'plan_id' => $this->plan->id, 'module_id' => null, 'unit_amount' => '800.00']);
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'module_id' => $this->module->id, 'unit_amount' => '150.00']);
    $this->plan->prices()->where('currency', 'TRY')->where('billing_period', 'monthly')->update(['amount' => '2000.00']);

    $quote = $this->quoter->quoteRenewal($subscription, 'tr');

    expect($quote->subtotal)->toBe('950.0000')
        ->and($quote->taxTotal)->toBe('190.0000')
        ->and($quote->total)->toBe('1140.0000');
});

it('applies a pending reprice only from its effective date and skips removed items', function () {
    $subscription = Subscription::factory()->create();
    SubscriptionItem::factory()->create([
        'subscription_id' => $subscription->id, 'kind' => ItemKind::Plan, 'plan_id' => $this->plan->id, 'module_id' => null,
        'unit_amount' => '800.00', 'pending_unit_amount' => '1000.00', 'pending_effective_at' => $subscription->current_period_end->subDay(),
    ]);
    SubscriptionItem::factory()->create(['subscription_id' => $subscription->id, 'module_id' => $this->module->id, 'unit_amount' => '150.00', 'status' => ItemStatus::ScheduledRemoval]);

    $quote = $this->quoter->quoteRenewal($subscription, 'tr');

    expect($quote->subtotal)->toBe('1000.0000')->and($quote->lines)->toHaveCount(1);
});
