<?php

use App\Http\Middleware\RequestId;
use Illuminate\Support\Facades\Context;

it('adds a ULID request id to every response', function () {
    $response = $this->get('/');

    expect($response->headers->get(RequestId::HEADER))->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/');
});

it('gives each request its own id', function () {
    $first = $this->get('/')->headers->get(RequestId::HEADER);
    $second = $this->get('/')->headers->get(RequestId::HEADER);

    expect($first)->not->toBe($second);
});

it('keeps a safe id sent by the reverse proxy', function () {
    $response = $this->withHeader(RequestId::HEADER, 'proxy-req-12345')->get('/');

    expect($response->headers->get(RequestId::HEADER))->toBe('proxy-req-12345');
});

it('replaces an unsafe incoming id so the log cannot be forged', function (string $incoming) {
    $response = $this->withHeader(RequestId::HEADER, $incoming)->get('/');

    expect($response->headers->get(RequestId::HEADER))->not->toBe($incoming)->toHaveLength(26);
})->with([
    'too short' => ['abc'],
    'newline injection' => ["abcdefgh\nINJECTED"],
    'markup' => ['<script>alert(1)</script>'],
    'too long' => [str_repeat('a', 65)],
]);

it('puts the id into the log context of the request', function () {
    $response = $this->withHeader(RequestId::HEADER, 'context-check-001')->get('/');

    expect($response->headers->get(RequestId::HEADER))->toBe('context-check-001')
        ->and(Context::get(RequestId::CONTEXT_KEY))->toBe('context-check-001');
});
