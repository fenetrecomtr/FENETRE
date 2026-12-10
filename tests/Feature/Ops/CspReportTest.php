<?php

use App\Support\Ops\ContentSecurityPolicy;
use Illuminate\Support\Facades\Log;

it('accepts a legacy CSP report with 204 and logs only diagnostic fields without query strings', function () {
    Log::shouldReceive('channel')->with('security')->once()->andReturnSelf();
    Log::shouldReceive('warning')->once()->withArgs(function (string $message, array $context): bool {
        return $message === 'csp_violation'
            && $context['blocked-uri'] === 'https://evil.example/x.js'
            && $context['document-uri'] === 'https://site.example/page'
            && $context['violated-directive'] === "script-src 'self'"
            && ! array_key_exists('original-policy', $context);
    });

    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], json_encode(['csp-report' => [
        'document-uri' => 'https://site.example/page?token=SECRET',
        'blocked-uri' => 'https://evil.example/x.js?k=1',
        'violated-directive' => "script-src 'self'",
        'original-policy' => "default-src 'none'",
    ]]))->assertNoContent();
});

it('accepts the newer reports array format', function () {
    Log::shouldReceive('channel')->with('security')->once()->andReturnSelf();
    Log::shouldReceive('warning')->once()->withArgs(fn (string $message, array $context): bool => ($context['effective-directive'] ?? null) === 'img-src');

    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/reports+json'], json_encode([
        ['type' => 'csp-violation', 'body' => ['effectiveDirective' => 'img-src', 'blockedURL' => 'x']],
    ]))->assertNoContent();
});

it('answers 204 without logging for garbage and oversized bodies', function () {
    Log::shouldReceive('channel')->never();

    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/json'], 'not json')->assertNoContent();
    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['csp-report' => ['blocked-uri' => str_repeat('a', 9000)]]))->assertNoContent();
});

it('needs no session or CSRF token and sets no cookies', function () {
    $response = $this->post('/csp-report', []);

    $response->assertNoContent();
    expect($response->headers->getCookies())->toBe([]);
});

it('is rate limited per client', function () {
    foreach (range(1, 30) as $ignored) {
        $this->post('/csp-report', [])->assertNoContent();
    }

    $this->post('/csp-report', [])->assertStatus(429);
});

it('points both policies at the in-app report endpoint by default and honours extra form-action origins', function () {
    config(['ops.security_headers.csp_report_uri' => null, 'ops.security_headers.extra_form_action_sources' => ['https://pay.example']]);

    $public = ContentSecurityPolicy::forPublic();
    $panel = ContentSecurityPolicy::forPanel();

    expect($public)->toContain('report-uri /csp-report')->toContain("form-action 'self' https://pay.example")
        ->and($panel)->toContain('report-uri /csp-report')->toContain("form-action 'self' https://pay.example");
});

it('derives the panel realtime origin from the Reverb client options and omits it when realtime is off', function () {
    config([
        'panel.realtime.enabled' => true,
        'broadcasting.connections.reverb.options' => ['host' => 'rt.example.test', 'port' => 8443, 'scheme' => 'https'],
    ]);

    expect(ContentSecurityPolicy::forPanel())->toContain('wss://rt.example.test:8443');

    config(['panel.realtime.enabled' => false]);

    expect(ContentSecurityPolicy::forPanel())->not->toContain('rt.example.test');
});
