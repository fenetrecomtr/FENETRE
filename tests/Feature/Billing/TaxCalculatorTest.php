<?php

use App\Enums\Billing\TaxBlockReason;
use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Enums\Billing\TaxTreatment;
use App\Services\Billing\Tax\TaxCalculator;
use App\Services\Billing\Tax\TaxContext;
use Carbon\CarbonImmutable;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    $this->tax = app(TaxCalculator::class);
    $this->date = CarbonImmutable::parse('2026-12-03');
    config(['billing.sell_domestic' => true, 'billing.oss.enabled' => false]);
    BillingFixtures::taxRate('TR', '20.0000');
});

function taxContext(string $buyer, TaxIdType $type = TaxIdType::None, TaxIdStatus $status = TaxIdStatus::Unchecked, bool $business = false, ?CarbonImmutable $date = null): TaxContext
{
    return new TaxContext('TR', $buyer, $type, $status, $business, $date ?? CarbonImmutable::parse('2026-12-03'));
}

it('applies the effective default domestic VAT rate', function () {
    $decision = $this->tax->decide(taxContext('TR', TaxIdType::TrVkn, TaxIdStatus::Valid, true));

    expect($decision->isBlocked())->toBeFalse()
        ->and($decision->treatment)->toBe(TaxTreatment::DomesticVat)
        ->and($decision->rate)->toBe('20.0000')
        ->and($decision->noteKey)->toBeNull();
});

it('taxes domestic individuals too', function () {
    $decision = $this->tax->decide(taxContext('TR'));

    expect($decision->treatment)->toBe(TaxTreatment::DomesticVat);
});

it('picks the rate that was in force on the document date', function () {
    $this->travelTo('2026-12-03');
    BillingFixtures::taxRate('TR', '18.0000', '2020-01-01', '2023-07-09');

    expect($this->tax->decide(taxContext('TR', date: CarbonImmutable::parse('2022-01-01')))->rate)->toBe('18.0000')
        ->and($this->tax->decide(taxContext('TR', date: CarbonImmutable::parse('2023-07-10')))->rate)->toBe('20.0000')
        ->and($this->tax->decide(taxContext('TR', date: CarbonImmutable::parse('2023-07-09')))->rate)->toBe('18.0000');
});

it('blocks domestic sales when no rate is in force or domestic sales are off', function () {
    expect($this->tax->decide(taxContext('TR', date: CarbonImmutable::parse('2019-01-01')))->blockReason)->toBe(TaxBlockReason::RateMissing);

    config(['billing.sell_domestic' => false]);

    expect($this->tax->decide(taxContext('TR'))->blockReason)->toBe(TaxBlockReason::DomesticSalesDisabled);
});

it('applies reverse charge only to EU businesses with a verified VAT number', function () {
    $decision = $this->tax->decide(taxContext('DE', TaxIdType::EuVat, TaxIdStatus::Valid, true));

    expect($decision->treatment)->toBe(TaxTreatment::ReverseCharge)
        ->and($decision->rate)->toBe('0.0000')
        ->and($decision->noteKey)->toBe('billing.tax_notes.reverse_charge');
});

it('blocks EU businesses whose VAT number is missing, unverified, invalid or unverifiable', function (TaxIdType $type, TaxIdStatus $status, TaxBlockReason $reason) {
    expect($this->tax->decide(taxContext('FR', $type, $status, true))->blockReason)->toBe($reason);
})->with([
    'no VAT type' => [TaxIdType::None, TaxIdStatus::Unchecked, TaxBlockReason::VatNumberRequired],
    'other id type' => [TaxIdType::Other, TaxIdStatus::Valid, TaxBlockReason::VatNumberRequired],
    'unchecked' => [TaxIdType::EuVat, TaxIdStatus::Unchecked, TaxBlockReason::VatNotVerified],
    'invalid' => [TaxIdType::EuVat, TaxIdStatus::Invalid, TaxBlockReason::VatNumberRequired],
    'unavailable' => [TaxIdType::EuVat, TaxIdStatus::Unavailable, TaxBlockReason::VatVerificationUnavailable],
]);

it('sells to EU consumers only under OSS with a destination rate', function () {
    expect($this->tax->decide(taxContext('DE'))->blockReason)->toBe(TaxBlockReason::OssDisabled);

    config(['billing.oss.enabled' => true]);

    expect($this->tax->decide(taxContext('DE'))->blockReason)->toBe(TaxBlockReason::RateMissing);

    BillingFixtures::taxRate('DE', '19.0000');
    $decision = $this->tax->decide(taxContext('DE'));

    expect($decision->treatment)->toBe(TaxTreatment::OssDestination)
        ->and($decision->rate)->toBe('19.0000')
        ->and($decision->noteKey)->toBe('billing.tax_notes.oss_destination');
});

it('exempts exports to non-EU businesses and blocks non-EU individuals', function () {
    $export = $this->tax->decide(taxContext('US', TaxIdType::Other, TaxIdStatus::Unchecked, true));
    $individual = $this->tax->decide(taxContext('US'));

    expect($export->treatment)->toBe(TaxTreatment::ExportExempt)
        ->and($export->rate)->toBe('0.0000')
        ->and($export->noteKey)->toBe('billing.tax_notes.export_exempt')
        ->and($individual->blockReason)->toBe(TaxBlockReason::IndividualNotSupported);
});

it('treats every one of the 27 EU member states as EU', function (string $country) {
    expect($this->tax->isEuMember($country))->toBeTrue()
        ->and($this->tax->isEuMember(strtolower($country)))->toBeTrue();
})->with(['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE']);

it('does not treat non-EU or non-ISO codes as EU', function (string $country) {
    expect($this->tax->isEuMember($country))->toBeFalse();
})->with(['GB', 'TR', 'CH', 'NO', 'US', 'EL']);

it('distributes tax so line taxes add up to the document tax', function () {
    $decision = $this->tax->decide(taxContext('TR'));

    $taxes = $this->tax->distribute($decision, ['0.33', '0.33', '0.34'], 'TRY');

    expect($taxes)->toBe(['0.0700', '0.0700', '0.0600'])
        ->and($this->tax->distribute($decision, [], 'TRY'))->toBe([]);
});

it('computes zero tax for exempt treatments', function () {
    config(['billing.oss.enabled' => false]);
    $decision = $this->tax->decide(taxContext('DE', TaxIdType::EuVat, TaxIdStatus::Valid, true));

    expect($this->tax->distribute($decision, ['1000.00', '200.00'], 'EUR'))->toBe(['0.0000', '0.0000']);
});
