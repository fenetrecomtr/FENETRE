<?php

use App\Models\License;
use App\Services\Licensing\LicenseKeyGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\Contract\ContractTestCase;

uses(ContractTestCase::class);

/*
| Sözleşme kapsamı C-27: lisans anahtarı biçimi ve rastgelelik. Anahtar CSPRNG kaynaklı 25 karakterlik Crockford base32'dir.
*/

it('generates 25 character Crockford keys in five groups of five without ambiguous letters', function () {
    $generator = app(LicenseKeyGenerator::class);

    foreach (range(1, 200) as $unused) {
        $key = $generator->generate();

        expect($key)->toMatch('/^[0-9A-HJKMNP-TV-Z]{5}(-[0-9A-HJKMNP-TV-Z]{5}){4}$/')
            ->and($key)->not->toMatch('/[ILOU]/')
            ->and($generator->looksValid($key))->toBeTrue();
    }
});

it('produces no duplicates in ten thousand keys', function () {
    $generator = app(LicenseKeyGenerator::class);
    $keys = array_map(fn () => $generator->generate(), range(1, 10_000));

    expect(count(array_unique($keys)))->toBe(10_000);
});

it('spreads characters evenly enough (coarse chi-square bound)', function () {
    $generator = app(LicenseKeyGenerator::class);
    $counts = array_fill_keys(str_split('0123456789ABCDEFGHJKMNPQRSTVWXYZ'), 0);

    foreach (range(1, 4000) as $unused) {
        foreach (str_split(str_replace('-', '', $generator->generate())) as $character) {
            $counts[$character]++;
        }
    }

    $total = array_sum($counts);
    $expected = $total / 32;
    $chiSquare = array_sum(array_map(fn (int $observed): float => (($observed - $expected) ** 2) / $expected, $counts));

    // 31 serbestlik derecesi, p=0.0001 kritik değeri ~61: bu sınır yalnızca bariz yanlılığı yakalar.
    expect($chiSquare)->toBeLessThan(75.0);
});

it('keeps the stored key digest unique per license', function () {
    $first = License::factory()->create();
    $second = License::factory()->create();

    expect($first->key_hash)->not->toBe($second->key_hash)->and($first->key_hash)->toBe(hash('sha256', $first->key));
    expect(fn () => License::factory()->create(['key_hash' => $first->key_hash]))->toThrow(UniqueConstraintViolationException::class);
});
