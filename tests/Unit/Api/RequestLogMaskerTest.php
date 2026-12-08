<?php

use App\Services\Api\RequestLogMasker;

it('masks secret-looking headers and nested payload values', function (): void {
    $masked = RequestLogMasker::headers([
        'authorization' => ['Bearer 12|abcdef'],
        'cookie' => 'session=1',
        'x-api-key' => 'k',
        'accept' => 'application/json',
    ]);

    expect($masked['authorization'])->toBe(RequestLogMasker::MASK)
        ->and($masked['cookie'])->toBe(RequestLogMasker::MASK)
        ->and($masked['x-api-key'])->toBe(RequestLogMasker::MASK)
        ->and($masked['accept'])->toBe('application/json');

    $payload = RequestLogMasker::payload(['user' => ['name' => 'Ada', 'password' => 'p', 'client_secret' => 's'], 'note' => 'ok']);

    expect($payload['user']['password'])->toBe(RequestLogMasker::MASK)
        ->and($payload['user']['client_secret'])->toBe(RequestLogMasker::MASK)
        ->and($payload['user']['name'])->toBe('Ada')
        ->and($payload['note'])->toBe('ok');
});

it('strips query string and fragment from the logged path', function (): void {
    expect(RequestLogMasker::path('/api/v1/customers?token=abc#frag'))->toBe('/api/v1/customers')
        ->and(RequestLogMasker::path('?x=1'))->toBe('/');
});
