<?php

use App\Site\Exceptions\InvalidSlugException;
use App\Site\Routing\PathNormalizer;
use App\Site\Routing\SlugGuard;

it('normalizes paths to a single lowercase form without query, fragment or slashes', function (string $input, string $expected) {
    expect(PathNormalizer::normalize($input))->toBe($expected);
})->with([
    ['/Blog/Yazi/?page=2#top', 'blog/yazi'],
    ['//a///b//', 'a/b'],
    ['', ''],
    ['/', ''],
]);

it('turns text into ascii slugs using the locale rules', function () {
    $guard = new SlugGuard;

    expect($guard->slugify('Fiyatlandırma ve Şirket', 'tr'))->toBe('fiyatlandirma-ve-sirket')
        ->and($guard->slugify('Über uns', 'de'))->toBe('ueber-uns');
});

it('validates slug shape', function (string $slug, bool $valid) {
    expect((new SlugGuard)->isValid($slug))->toBe($valid);
})->with([
    ['preise', true],
    ['a-b-c1', true],
    ['', false],
    ['-a', false],
    ['a--b', false],
    ['Üst', false],
    ['a b', false],
    ['a/b', false],
]);

it('rejects reserved first segments and locale codes but allows them deeper', function () {
    $guard = new SlugGuard;

    expect(fn () => $guard->assertPathAllowed('admin'))->toThrow(InvalidSlugException::class)
        ->and(fn () => $guard->assertPathAllowed('en/news'))->toThrow(InvalidSlugException::class)
        ->and(fn () => $guard->assertPathAllowed('blog/admin'))->not->toThrow(InvalidSlugException::class)
        ->and(fn () => $guard->assertPathAllowed('search', allowReserved: true))->not->toThrow(InvalidSlugException::class)
        ->and(fn () => $guard->assertPathAllowed(''))->not->toThrow(InvalidSlugException::class);
});

it('rejects a path whose later segment is malformed', function () {
    expect(fn () => (new SlugGuard)->assertPathAllowed('blog/Bad Slug'))->toThrow(InvalidSlugException::class);
});
