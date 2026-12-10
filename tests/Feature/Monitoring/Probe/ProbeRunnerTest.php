<?php

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Services\Monitoring\Probe\ExpectedStatus;
use App\Services\Monitoring\Probe\ProbeRunner;
use App\Services\Monitoring\Probe\ProbeTarget;
use App\Support\Monitoring\Thresholds;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/../Engine/EngineFixtures.php';

function probeTarget(array $overrides = []): ProbeTarget
{
    return new ProbeTarget(...[
        'url' => 'https://customer.example.org/up',
        'scheme' => 'https',
        'host' => 'customer.example.org',
        'expectedStatus' => ExpectedStatus::parse('200-299'),
        ...$overrides,
    ]);
}

beforeEach(function (): void {
    EngineFixtures::fakeDns();
    EngineFixtures::fakeCertificate(null);
    config(['monitoring.allow_private_targets' => false, 'app.name' => 'Acme Panel']);
    $this->runner = app(ProbeRunner::class);
    $this->limits = new Thresholds;
});

it('reports a successful probe with timings and the pinned address', function (): void {
    Http::fake(['*' => Http::response('OK', 200)]);

    $result = $this->runner->run(probeTarget(), $this->limits);

    expect($result->outcome)->toBe(ProbeOutcome::Ok)
        ->and($result->failure)->toBeNull()
        ->and($result->httpStatus)->toBe(200)
        ->and($result->latencyMs)->toBeInt()
        ->and($result->ttfbMs)->toBeInt()
        ->and($result->resolvedIp)->toBe('93.184.216.34');
});

it('pins the connection to the validated address for both default ports', function (): void {
    $captured = [];
    Http::fake(function (Request $request, array $options) use (&$captured) {
        $captured = $options;

        return Http::response('OK', 200);
    });

    $this->runner->run(probeTarget(), $this->limits);

    // Doğrulanan IP'ye sabitleme (SSRF / DNS rebinding koruması): ikinci bir DNS sorgusu yapılmaz.
    expect($captured['curl'][CURLOPT_RESOLVE] ?? [])->toContain('customer.example.org:443:93.184.216.34', 'customer.example.org:80:93.184.216.34');
});

it('classifies a response slower than the threshold as slow', function (): void {
    Http::fake(function () {
        usleep(160_000);

        return Http::response('OK', 200);
    });

    $result = $this->runner->run(probeTarget(), new Thresholds(degradedLatencyMs: 100));

    expect($result->outcome)->toBe(ProbeOutcome::Slow)->and($result->failure)->toBeNull();
});

it('fails on unexpected http status codes', function (int $status): void {
    Http::fake(['*' => Http::response('nope', $status)]);

    $result = $this->runner->run(probeTarget(), $this->limits);

    expect($result->outcome)->toBe(ProbeOutcome::Fail)
        ->and($result->failure)->toBe(ProbeFailure::HttpStatus)
        ->and($result->httpStatus)->toBe($status);
})->with([404, 500, 503]);

it('accepts a custom list of expected statuses', function (): void {
    Http::fake(['*' => Http::response('', 204)]);

    $result = $this->runner->run(probeTarget(['expectedStatus' => ExpectedStatus::parse('204')]), $this->limits);

    expect($result->outcome)->toBe(ProbeOutcome::Ok);
});

it('maps connection errors to failure codes', function (string $message, ProbeFailure $failure): void {
    Http::fake(fn () => throw new ConnectionException($message));

    $result = $this->runner->run(probeTarget(), $this->limits);

    expect($result->outcome)->toBe(ProbeOutcome::Fail)->and($result->failure)->toBe($failure);
})->with([
    'timeout' => ['cURL error 28: Operation timed out after 10001 milliseconds', ProbeFailure::Timeout],
    'dns' => ['cURL error 6: Could not resolve host: customer.example.org', ProbeFailure::Dns],
    'tls certificate' => ['cURL error 60: SSL certificate problem: certificate has expired', ProbeFailure::Tls],
    'tls handshake' => ['cURL error 35: SSL connect error', ProbeFailure::Tls],
    'refused' => ['cURL error 7: Failed to connect to host port 443', ProbeFailure::Connect],
    'unknown' => ['something odd happened', ProbeFailure::Connect],
]);

it('requires the keyword in the body', function (): void {
    Http::fake(['*' => Http::response('<html>All systems nominal</html>', 200)]);

    $found = $this->runner->run(probeTarget(['keyword' => 'nominal']), $this->limits);
    $missing = $this->runner->run(probeTarget(['keyword' => 'absent']), $this->limits);

    expect($found->outcome)->toBe(ProbeOutcome::Ok)
        ->and($missing->failure)->toBe(ProbeFailure::Keyword);
});

it('reads at most 64 KB of the body and reports an oversized response', function (): void {
    $body = str_repeat('a', ProbeRunner::BODY_LIMIT_BYTES + 5000).'needle';
    Http::fake(['*' => Http::response($body, 200)]);

    $result = $this->runner->run(probeTarget(['keyword' => 'needle']), $this->limits);

    expect($result->failure)->toBe(ProbeFailure::BodyTooLarge);
});

it('follows a redirect within the same host up to three hops', function (): void {
    Http::fake([
        'https://customer.example.org/up' => Http::response('', 301, ['Location' => '/health']),
        'https://customer.example.org/health' => Http::response('', 302, ['Location' => 'https://customer.example.org/ok']),
        'https://customer.example.org/ok' => Http::response('fine', 200),
    ]);

    $result = $this->runner->run(probeTarget(), $this->limits);

    expect($result->outcome)->toBe(ProbeOutcome::Ok);
    Http::assertSentCount(3);
});

it('rejects redirects to a different host, to http and beyond three hops', function (int $status, ?string $location): void {
    Http::fake(['*' => Http::response('', $status, $location === null ? [] : ['Location' => $location])]);

    $result = $this->runner->run(probeTarget(), $this->limits);

    expect($result->outcome)->toBe(ProbeOutcome::Fail)->and($result->failure)->toBe(ProbeFailure::Redirect);
})->with([
    'other host' => [302, 'https://evil.example.net/'],
    'internal host' => [302, 'https://169.254.169.254/latest'],
    'downgrade to http' => [301, 'http://customer.example.org/up'],
    'custom port' => [301, 'https://customer.example.org:8443/up'],
    'missing location' => [301, null],
    'redirect loop' => [302, '/up'],
]);

it('upgrades http to https on the same host', function (): void {
    Http::fake([
        'http://customer.example.org/up' => Http::response('', 301, ['Location' => 'https://customer.example.org/up']),
        'https://customer.example.org/up' => Http::response('OK', 200),
    ]);

    $result = $this->runner->run(probeTarget(['url' => 'http://customer.example.org/up', 'scheme' => 'http']), $this->limits);

    expect($result->outcome)->toBe(ProbeOutcome::Ok);
});

it('refuses blocked targets without sending any request', function (): void {
    EngineFixtures::fakeDns(['customer.example.org' => ['10.0.0.9']]);
    $this->runner = app(ProbeRunner::class);
    Http::fake();

    $result = $this->runner->run(probeTarget(), $this->limits);

    expect($result->failure)->toBe(ProbeFailure::BlockedTarget)->and($result->outcome)->toBe(ProbeOutcome::Fail);
    Http::assertNothingSent();
});

it('sends no cookies or credentials and identifies itself from the configured site name', function (): void {
    Http::fake(['*' => Http::response('OK')]);

    $this->runner->run(probeTarget(), $this->limits);

    Http::assertSent(function (Request $request): bool {
        return ! $request->hasHeader('Authorization')
            && ! $request->hasHeader('Cookie')
            && $request->header('User-Agent') === ['acme-panel-monitor/1.0']
            && $request->method() === 'GET';
    });
});

it('uses head only when no keyword is needed', function (): void {
    Http::fake(['*' => Http::response('')]);

    $this->runner->run(probeTarget(['method' => 'HEAD']), $this->limits);
    $this->runner->run(probeTarget(['method' => 'HEAD', 'keyword' => 'x']), $this->limits);

    $methods = collect(Http::recorded())->map(fn (array $pair): string => $pair[0]->method())->all();

    expect($methods)->toBe(['HEAD', 'GET']);
});

it('reads the certificate expiry for https targets only', function (): void {
    $expires = CarbonImmutable::parse('2027-03-01 00:00:00', 'UTC');
    EngineFixtures::fakeCertificate($expires);
    $this->runner = app(ProbeRunner::class);
    Http::fake(['*' => Http::response('OK')]);

    $secure = $this->runner->run(probeTarget(), $this->limits);
    $plain = $this->runner->run(probeTarget(['url' => 'http://customer.example.org/up', 'scheme' => 'http']), $this->limits);

    expect($secure->tlsExpiresAt?->equalTo($expires))->toBeTrue()->and($plain->tlsExpiresAt)->toBeNull();
});

it('never lets an unexpected error escape', function (): void {
    Http::fake(fn () => throw new RuntimeException('boom'));

    $result = $this->runner->run(probeTarget(), $this->limits);

    expect($result->outcome)->toBe(ProbeOutcome::Fail)->and($result->failure)->toBe(ProbeFailure::Unknown);
});
