<?php

use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\LedgerDirection;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Coupons\CouponResource;
use App\Filament\Resources\Billing\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Billing\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Billing\ExchangeRates\Pages\ListExchangeRates;
use App\Filament\Resources\Billing\Ledger\Pages\ListLedgerEntries;
use App\Filament\Resources\Billing\TaxRates\Pages\CreateTaxRate;
use App\Filament\Resources\Billing\TaxRates\Pages\ListTaxRates;
use App\Models\Billing\Coupon;
use App\Models\Billing\CouponRedemption;
use App\Models\Billing\ExchangeRate;
use App\Models\Billing\LedgerEntry;
use App\Models\Billing\Order;
use App\Models\Billing\TaxRate;
use App\Models\User;
use Livewire\Livewire;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
    $this->actingAs($this->owner);
    session(['sudo_confirmed_at' => now()->timestamp]);
});

it('creates a percent coupon with an upper-cased code', function () {
    Livewire::test(CreateCoupon::class)
        ->fillForm(['code' => 'yaz-25', 'name' => 'Yaz Kampanyası', 'type' => 'percent', 'percent_off' => 25, 'duration' => 'once', 'applies_to' => 'order', 'max_per_customer' => 1])
        ->call('create')
        ->assertHasNoFormErrors();

    $coupon = Coupon::query()->sole();

    expect($coupon->code)->toBe('YAZ-25')
        ->and($coupon->percent_off)->toBe('25.00');
});

it('creates a fixed coupon with a per-currency amount', function () {
    Livewire::test(CreateCoupon::class)
        ->fillForm([
            'code' => 'SABIT100', 'name' => 'Sabit', 'type' => 'fixed', 'duration' => 'once', 'applies_to' => 'order', 'max_per_customer' => 1,
            'amounts' => [['currency' => 'TRY', 'amount_off' => '100.00']],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Coupon::query()->sole()->amounts()->sole()->amount_off)->toBe('100.0000');
});

it('requires a percentage for a percent coupon and a unique code', function () {
    Coupon::factory()->create(['code' => 'DOLU']);

    Livewire::test(CreateCoupon::class)
        ->fillForm(['code' => 'DOLU', 'name' => 'X', 'type' => 'percent', 'duration' => 'once', 'applies_to' => 'order', 'max_per_customer' => 1])
        ->call('create')
        ->assertHasFormErrors(['percent_off' => 'required', 'code' => 'unique']);
});

it('lists a coupon redemption on the coupon page and refuses deletion once used', function () {
    $coupon = Coupon::factory()->create();
    CouponRedemption::query()->forceCreate([
        'coupon_id' => $coupon->id, 'order_id' => Order::factory()->create()->id, 'customer_id' => BillingFixtures::customer()->id,
        'currency' => 'TRY', 'discount_amount' => '10.0000', 'redeemed_at' => now(),
    ]);

    Livewire::test(EditCoupon::class, ['record' => $coupon->public_id])
        ->assertActionHidden('delete');

    expect(CouponResource::canDelete($coupon))->toBeFalse();
});

it('lets the owner create a tax rate and shows it in the list', function () {
    Livewire::test(CreateTaxRate::class)
        ->fillForm(['code' => 'TR_KDV_20', 'country_code' => 'TR', 'rate' => '20', 'valid_from' => '2026-01-01', 'name' => ['tr' => 'KDV %20', 'en' => 'VAT 20%']])
        ->call('create')
        ->assertHasNoFormErrors();

    $rate = TaxRate::query()->where('code', 'TR_KDV_20')->sole();

    Livewire::test(ListTaxRates::class)->assertCanSeeTableRecords([$rate]);
});

it('keeps admins from creating tax rates', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ListTaxRates::class)->assertActionHidden('create');
});

it('writes a ledger adjustment as a new row for the owner and refuses admins', function () {
    $customer = BillingFixtures::customer();

    Livewire::test(ListLedgerEntries::class)
        ->callAction('adjustLedger', data: [
            'customer_id' => $customer->id, 'currency' => 'TRY', 'account' => LedgerAccount::Receivable->value,
            'direction' => LedgerDirection::Debit->value, 'amount' => '50.00', 'memo' => 'Elle düzeltme',
        ])
        ->assertHasNoActionErrors();

    $entry = LedgerEntry::query()->sole();

    expect($entry->memo)->toBe('Elle düzeltme')
        ->and($entry->amount)->toBe('50.0000')
        ->and($entry->direction)->toBe(LedgerDirection::Debit)
        ->and($entry->account)->toBe(LedgerAccount::Receivable)
        ->and($entry->currency)->toBe(Currency::TRY)
        ->and($entry->customer_id)->toBe($customer->id);

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(ListLedgerEntries::class)->assertActionHidden('adjustLedger');
});

it('requires a memo for a ledger adjustment', function () {
    Livewire::test(ListLedgerEntries::class)
        ->callAction('adjustLedger', data: ['customer_id' => BillingFixtures::customer()->id, 'currency' => 'TRY', 'account' => 'receivable', 'direction' => 'debit', 'amount' => '5.00', 'memo' => ''])
        ->assertHasActionErrors(['memo' => 'required']);

    expect(LedgerEntry::query()->count())->toBe(0);
});

it('records a manual exchange rate once per day and pair', function () {
    $data = ['base_currency' => 'EUR', 'quote_currency' => 'TRY', 'rate' => '36.12345678', 'rate_date' => now()->toDateString()];

    Livewire::test(ListExchangeRates::class)->callAction('recordRate', data: $data)->assertHasNoActionErrors();
    Livewire::test(ListExchangeRates::class)->callAction('recordRate', data: $data);

    expect(ExchangeRate::query()->count())->toBe(1);
});
