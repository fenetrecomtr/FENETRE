<?php

use App\Services\Support\Inbound\AuthenticationResults;

it('treats a missing header as unauthenticated but not failed', function () {
    $results = AuthenticationResults::parse(null);

    expect($results->present)->toBeFalse()
        ->and($results->failed())->toBeFalse()
        ->and($results->alignedWith('user@example.com'))->toBeFalse();
});

it('accepts an aligned dmarc pass', function () {
    $results = AuthenticationResults::parse('mx.example.net; dmarc=pass header.from=example.com');

    expect($results->alignedWith('user@example.com'))->toBeTrue();
});

it('binds a dmarc pass to the header.from domain it evaluated', function (string $header, bool $expected) {
    expect(AuthenticationResults::parse($header)->alignedWith('user@customer.example'))->toBe($expected);
})->with([
    'dmarc of another domain' => ['mx.example.net; dmarc=pass header.from=attacker.test', false],
    'dmarc of a subdomain' => ['mx.example.net; dmarc=pass header.from=mail.customer.example', true],
    'dmarc without header.from' => ['mx.example.net; dmarc=pass', true],
]);

it('accepts an spf or dkim pass only when the checked domain is aligned with From', function (string $header, bool $expected) {
    expect(AuthenticationResults::parse($header)->alignedWith('user@customer.example'))->toBe($expected);
})->with([
    'spf aligned' => ['mx.example.net; spf=pass smtp.mailfrom=bounce@customer.example', true],
    'spf subdomain' => ['mx.example.net; spf=pass smtp.mailfrom=bounce@mail.customer.example', true],
    'spf of attacker domain' => ['mx.example.net; spf=pass smtp.mailfrom=bounce@attacker.test', false],
    'dkim aligned' => ['mx.example.net; dkim=pass header.d=customer.example', true],
    'dkim of attacker domain' => ['mx.example.net; dkim=pass header.d=attacker.test', false],
    'no passing method' => ['mx.example.net; spf=none', false],
]);

it('flags dmarc failure and unrescued spf or dkim failure as spoofed', function (string $header, bool $failed) {
    expect(AuthenticationResults::parse($header)->failed())->toBe($failed);
})->with([
    'dmarc fail' => ['mx.example.net; dmarc=fail', true],
    'spf fail alone' => ['mx.example.net; spf=fail', true],
    'spf fail but dkim pass' => ['mx.example.net; spf=fail; dkim=pass header.d=a.test', false],
    'dmarc pass overrides' => ['mx.example.net; dmarc=pass; spf=fail', false],
]);

it('ignores headers written by an authserv-id that is not trusted', function () {
    $header = 'evil.example; dmarc=pass header.from=customer.example';

    expect(AuthenticationResults::parse($header, ['mx.desk.example.net'])->alignedWith('user@customer.example'))->toBeFalse()
        ->and(AuthenticationResults::parse($header, ['evil.example'])->alignedWith('user@customer.example'))->toBeTrue();
});
