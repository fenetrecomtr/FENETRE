<?php

use App\Services\Search\SearchTextFolder;

it('folds Turkish letters so that dotted and dotless i variants meet', function () {
    expect(SearchTextFolder::fold('İstanbul'))->toBe('istanbul')
        ->and(SearchTextFolder::fold('IŞIK'))->toBe(SearchTextFolder::fold('ışık'))
        ->and(SearchTextFolder::fold('ışık'))->toBe(SearchTextFolder::fold('isik'))
        ->and(SearchTextFolder::fold('Çağrı Merkezi'))->toBe('cagri merkezi')
        ->and(SearchTextFolder::fold('Güneş Öğretmen'))->toBe('gunes ogretmen');
});

it('strips accents of other supported languages and collapses whitespace', function () {
    expect(SearchTextFolder::fold("  Café   Müller\tStraße  "))->toBe('cafe muller strasse')
        ->and(SearchTextFolder::fold('Zoë Élan'))->toBe('zoe elan');
});

it('reduces phone-like queries to digits', function () {
    expect(SearchTextFolder::digits('+90 (532) 111-22-33'))->toBe('905321112233')
        ->and(SearchTextFolder::digits('abc'))->toBe('');
});
