<?php

use App\Models\Cms\Redirect;
use App\Site\Blocks\RichTextSanitizer;
use App\Site\Blocks\Rules\SafeUrl;
use App\Site\Routing\SafeInternalPath;

it('accepts only genuine site paths as internal targets', function (string $target, bool $safe) {
    expect(SafeInternalPath::isSafe($target))->toBe($safe);
})->with([
    ['/', true],
    ['/blog/?page=2', true],
    ['//evil.example', false],
    ['/\\evil.example', false],
    ['/\\/evil.example', false],
    ["/\t/evil.example", false],
    ["/\n/evil.example", false],
]);

it('rejects redirect targets that browsers resolve to another host', function (string $target) {
    expect(fn () => Redirect::query()->create(['from_path' => 'eski', 'to_url' => $target]))
        ->toThrow(InvalidArgumentException::class);
})->with(['/\\evil.example', "/\t/evil.example", '//evil.example', 'https://evil.example/']);

it('never follows an unsafe stored redirect target at request time', function () {
    // Doğrulayıcıyı aşan (içe aktarma, doğrudan veritabanı yazımı) kayıt simülasyonu.
    Redirect::withoutEvents(fn () => Redirect::query()->create(['from_path' => 'tuzak', 'to_url' => '/\\evil.example']));

    $this->get('/tuzak/')->assertNotFound()->assertHeaderMissing('Location');
});

it('rejects unsafe link targets in block fields', function (string $value, bool $valid) {
    $failed = false;
    (new SafeUrl)->validate('url', $value, function () use (&$failed) {
        $failed = true;

        return new class
        {
            public function translate(): void {}
        };
    });

    expect($failed)->toBe(! $valid);
})->with([
    ['/fiyatlar', true],
    ['#bolum', true],
    ['https://example.com/a?b=1#c', true],
    ['mailto:destek@example.com', true],
    ['/\\evil.example', false],
    ["/\t/evil.example", false],
    ['//evil.example', false],
    ['javascript:alert(1)', false],
    ['https://example.com@evil.example/', false],
]);

it('drops protocol-relative and script links from rich text', function () {
    $clean = app(RichTextSanitizer::class)->clean('<a href="//evil.example">a</a><a href="javascript:alert(1)">b</a><a href="/\\evil.example">c</a><a href="/ok">d</a>');

    expect($clean)->not->toContain('evil.example')->not->toContain('javascript')->toContain('href="/ok"');
});
