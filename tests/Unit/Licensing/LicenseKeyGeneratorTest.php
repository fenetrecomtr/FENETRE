<?php

use App\Services\Licensing\LicenseKeyGenerator;

it('produces 25 crockford base32 characters in five dash separated groups', function () {
    $key = (new LicenseKeyGenerator)->generate();

    expect($key)->toMatch('/^[0-9A-HJKMNP-TV-Z]{5}(-[0-9A-HJKMNP-TV-Z]{5}){4}$/D')
        ->and(strlen($key))->toBe(29);
});

it('generates unique keys', function () {
    $generator = new LicenseKeyGenerator;
    $keys = array_map(fn () => $generator->generate(), range(1, 500));

    expect(count(array_unique($keys)))->toBe(500);
});

it('hashes the raw string with sha256 without normalisation', function () {
    $generator = new LicenseKeyGenerator;

    expect($generator->hash(' abc '))->toBe(hash('sha256', ' abc '))
        ->and($generator->hash('abc'))->not->toBe($generator->hash('ABC'));
});

it('uses the last group as the hint', function () {
    expect((new LicenseKeyGenerator)->hint('AAAAA-BBBBB-CCCCC-DDDDD-EEEEE'))->toBe('EEEEE');
});

it('uses every alphabet symbol without bias towards the first ones', function () {
    $generator = new LicenseKeyGenerator;
    $counts = [];

    foreach (range(1, 400) as $_) {
        foreach (str_split(str_replace('-', '', $generator->generate())) as $character) {
            $counts[$character] = ($counts[$character] ?? 0) + 1;
        }
    }

    // 10 000 örnek / 32 sembol = ortalama 312; kaba bir yanlılık eşiği.
    expect(count($counts))->toBe(32)->and(min($counts))->toBeGreaterThan(220)->and(max($counts))->toBeLessThan(410);
});
