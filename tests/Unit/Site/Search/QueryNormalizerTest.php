<?php

use App\Site\Search\QueryNormalizer;
use App\Site\Search\Snippeter;

beforeEach(function () {
    $this->normalizer = app(QueryNormalizer::class);
});

it('folds Turkish, German and French letters so accents and case never matter', function (string $input, string $folded) {
    expect($this->normalizer->fold($input))->toBe($folded);
})->with([
    'turkish dotted capital' => ['İSTANBUL ŞEHİR', 'istanbul sehir'],
    'turkish dotless' => ['ışık ÇAĞRI GÜNÜ', 'isik cagri gunu'],
    'german sharp s and umlauts' => ['Größe & Übersicht', 'grosse ubersicht'],
    'french accents and ligature' => ['Café, ÉQUIPE et cœur', 'cafe equipe et coeur'],
    'dutch diaeresis' => ['Reële ruimte', 'reele ruimte'],
    'punctuation and markup' => ['<b>Fiyat</b>; modül-listesi!', 'fiyat modul listesi'],
]);

it('stems Turkish inflections to the shared root', function (string $word, string $root) {
    expect($this->normalizer->tokens($word, 'tr'))->toBe([$root]);
})->with([
    ['fiyatlarımız', 'fiyat'],
    ['ürünler', 'urun'],
    ['modüllerin', 'modul'],
    ['sayfalar', 'sayfa'],
]);

it('stems plurals in the other languages without destroying short words', function () {
    expect($this->normalizer->tokens('plans', 'en'))->toBe(['plan'])
        ->and($this->normalizer->tokens('Preise', 'de'))->toBe(['preis'])
        ->and($this->normalizer->tokens('modules', 'fr'))->toBe(['modul'])
        ->and($this->normalizer->tokens('abonnementen', 'nl'))->toBe(['abonnement'])
        ->and($this->normalizer->tokens('is', 'en'))->toBe(['is']);
});

it('highlights accent-insensitively and escapes everything except the mark tag', function () {
    $snippeter = app(Snippeter::class);
    $html = (string) $snippeter->snippet('Wir bieten <script>alert(1)</script> Übersicht und Größe', ['ubersicht'], 200);

    expect($html)->toContain('<mark>Übersicht</mark>')
        ->and($html)->toContain('&lt;script&gt;')
        ->and($html)->not->toContain('<script>')
        ->and((string) $snippeter->highlight('Café Team', ['cafe']))->toBe('<mark>Café</mark> Team');
});
