<?php

use App\Services\Api\Turnstile\TurnstileVerifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

beforeEach(function (): void {
    config([
        'app.url' => 'https://panel.example.test',
        'api.turnstile' => ['enabled' => true, 'site_key' => 'site-key', 'secret_key' => 'secret-value', 'expected_hostnames' => [], 'fail_mode' => 'closed'],
    ]);
});

function turnstileResponse(array $body, int $status = 200): void
{
    Http::fake([TurnstileVerifier::VERIFY_URL => Http::response($body, $status)]);
}

it('passes a valid token and sends secret, response and IP to Cloudflare', function (): void {
    turnstileResponse(['success' => true, 'hostname' => 'panel.example.test', 'action' => 'contact']);

    $result = app(TurnstileVerifier::class)->verify('good-token', '203.0.113.9', 'contact');

    expect($result->passed)->toBeTrue();
    Http::assertSent(fn (Request $request): bool => $request->url() === TurnstileVerifier::VERIFY_URL
        && $request['secret'] === 'secret-value' && $request['response'] === 'good-token' && $request['remoteip'] === '203.0.113.9');
});

it('rejects a forged or failed token', function (): void {
    turnstileResponse(['success' => false, 'error-codes' => ['invalid-input-response']]);

    $result = app(TurnstileVerifier::class)->verify('forged', '203.0.113.9');

    expect($result->passed)->toBeFalse()->and($result->reason)->toBe('rejected')->and($result->errorCodes)->toBe(['invalid-input-response']);
});

it('rejects a reused token', function (): void {
    turnstileResponse(['success' => false, 'error-codes' => ['timeout-or-duplicate']]);

    expect(app(TurnstileVerifier::class)->verify('used', null)->errorCodes)->toBe(['timeout-or-duplicate']);
});

it('rejects hostname and action mismatches', function (array $body, string $reason): void {
    turnstileResponse($body);

    expect(app(TurnstileVerifier::class)->verify('t', null, 'contact')->reason)->toBe($reason);
})->with([
    'hostname' => [['success' => true, 'hostname' => 'evil.example.test', 'action' => 'contact'], 'hostname_mismatch'],
    'action' => [['success' => true, 'hostname' => 'panel.example.test', 'action' => 'login'], 'action_mismatch'],
]);

it('rejects empty and oversized tokens without calling Cloudflare', function (): void {
    Http::fake();

    expect(app(TurnstileVerifier::class)->verify(null, null)->reason)->toBe('missing_token')
        ->and(app(TurnstileVerifier::class)->verify(str_repeat('a', 3000), null)->reason)->toBe('missing_token');

    Http::assertNothingSent();
});

it('fails closed when Cloudflare is unreachable and fails open only when configured', function (): void {
    Http::fake(fn () => throw new ConnectionException('down'));

    $closed = app(TurnstileVerifier::class)->verify('t', null);
    expect($closed->passed)->toBeFalse()->and($closed->unreachable)->toBeTrue();

    config(['api.turnstile.fail_mode' => 'open']);
    expect(app(TurnstileVerifier::class)->verify('t', null)->passed)->toBeTrue();
});

it('rejects in every fail mode when Turnstile is enabled but the secret key is missing', function (string $mode): void {
    Http::fake();
    config(['api.turnstile.secret_key' => null, 'api.turnstile.fail_mode' => $mode]);

    $result = app(TurnstileVerifier::class)->verify('t', null);

    expect($result->passed)->toBeFalse()->and($result->reason)->toBe('misconfigured')->and($result->unreachable)->toBeFalse();
    Http::assertNothingSent();
})->with(['closed', 'open']);

it('treats a Cloudflare server error as unreachable', function (): void {
    turnstileResponse([], 500);

    expect(app(TurnstileVerifier::class)->verify('t', null)->unreachable)->toBeTrue();
});

it('skips verification when disabled and reports the site key', function (): void {
    config(['api.turnstile.enabled' => false]);
    Http::fake();

    expect(app(TurnstileVerifier::class)->verify(null, null)->passed)->toBeTrue()
        ->and(app(TurnstileVerifier::class)->siteKey())->toBe('site-key');
    Http::assertNothingSent();

    config(['api.turnstile.site_key' => null]);
    expect(app(TurnstileVerifier::class)->siteKey())->toBeNull();
});

it('never puts the secret key into the result or logs', function (): void {
    $logged = [];
    Log::listen(function (MessageLogged $event) use (&$logged): void {
        $logged[] = $event->message.json_encode($event->context);
    });
    turnstileResponse(['success' => false, 'error-codes' => ['bad-request']]);

    expect(json_encode(app(TurnstileVerifier::class)->verify('t', null)))->not->toContain('secret-value')
        ->and(implode("\n", $logged))->not->toContain('secret-value');
});
