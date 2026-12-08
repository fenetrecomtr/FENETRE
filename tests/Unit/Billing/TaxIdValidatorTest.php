<?php

use App\Enums\Billing\TaxIdStatus;
use App\Enums\Billing\TaxIdType;
use App\Services\Billing\Tax\TaxIdValidator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->validator = new TaxIdValidator;
    config(['billing.tax.vies_url' => 'https://vies.test/ms']);
});

it('validates Turkish tax numbers (VKN) locally', function (string $number, bool $valid) {
    expect($this->validator->isValidVkn($number))->toBe($valid);
})->with([
    ['1234567890', true],
    ['1234567891', false],
    ['123456789', false],
    ['12345678901', false],
    ['ABCDEFGHIJ', false],
]);

it('validates Turkish national ids (TCKN) locally', function (string $number, bool $valid) {
    expect($this->validator->isValidTckn($number))->toBe($valid);
})->with([
    ['10000000146', true],
    ['10000000147', false],
    ['01234567890', false],
    ['1000000014', false],
]);

it('normalizes the number and reports local results without network calls', function () {
    Http::fake();

    $valid = $this->validator->verify(TaxIdType::TrVkn, ' 1234 567 890 ', 'TR');
    $invalid = $this->validator->verify(TaxIdType::TrTckn, '10000000147', 'TR');

    expect($valid->status)->toBe(TaxIdStatus::Valid)
        ->and($valid->normalizedTaxId)->toBe('1234567890')
        ->and($valid->isValid())->toBeTrue()
        ->and($invalid->status)->toBe(TaxIdStatus::Invalid);

    Http::assertNothingSent();
});

it('does not verify types without an authority', function (TaxIdType $type) {
    expect($this->validator->verify($type, 'ABC123', 'US')->status)->toBe(TaxIdStatus::Unchecked);
})->with([TaxIdType::Other, TaxIdType::None]);

it('verifies EU VAT numbers through VIES', function () {
    Http::fake(['vies.test/ms/DE/vat/123456789' => Http::response(['isValid' => true, 'userError' => 'VALID'])]);

    $result = $this->validator->verify(TaxIdType::EuVat, 'DE 123456789', 'DE');

    expect($result->status)->toBe(TaxIdStatus::Valid)
        ->and($result->normalizedTaxId)->toBe('DE123456789');

    Http::assertSent(fn ($request) => $request->url() === 'https://vies.test/ms/DE/vat/123456789');
});

it('marks a rejected EU VAT number as invalid', function () {
    Http::fake(['vies.test/*' => Http::response(['isValid' => false, 'userError' => 'VALID'])]);

    expect($this->validator->verify(TaxIdType::EuVat, 'DE123456789', 'DE')->status)->toBe(TaxIdStatus::Invalid);
});

it('reports VIES outages as unavailable instead of invalid', function (Closure $fake) {
    Http::fake($fake);

    expect($this->validator->verify(TaxIdType::EuVat, 'DE123456789', 'DE')->status)->toBe(TaxIdStatus::Unavailable);
})->with([
    'server error' => [fn () => Http::response('error', 500)],
    'member state unavailable' => [fn () => Http::response(['isValid' => false, 'userError' => 'MS_UNAVAILABLE'])],
    'connection failure' => [fn () => throw new ConnectionException('timeout')],
]);

it('rejects malformed EU VAT numbers without a network call', function () {
    Http::fake();

    expect($this->validator->verify(TaxIdType::EuVat, 'DE$$', 'DE')->status)->toBe(TaxIdStatus::Invalid);

    Http::assertNothingSent();
});
