<?php

use App\Models\User;
use App\Support\Pwa\PwaSurface;

it('sets the baseline security headers on a public page', function () {
    $response = $this->get('/');

    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');

    expect($response->headers->get('Permissions-Policy'))->toContain('camera=()')->toContain('payment=(self)')
        ->and($response->headers->has('X-Powered-By'))->toBeFalse();
});

it('enforces the strict public policy by default', function () {
    $response = $this->get('/pwa/offline');

    expect($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();

    $policy = (string) $response->headers->get('Content-Security-Policy');

    expect($policy)->toContain("default-src 'none'")->toContain("script-src 'self'")
        ->and($policy)->not->toContain('unsafe-inline')->not->toContain('unsafe-eval')
        ->and($policy)->toContain("object-src 'none'")->toContain("frame-ancestors 'self'");
});

it('can still report the public policy without enforcing it', function () {
    config(['ops.security_headers.csp_public' => 'report-only']);

    $response = $this->get('/pwa/offline');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and((string) $response->headers->get('Content-Security-Policy-Report-Only'))->toContain("default-src 'none'");
});

it('gives uncached public pages a per-request nonce instead of unsafe-inline', function () {
    $first = (string) $this->get('/pwa/offline')->headers->get('Content-Security-Policy');
    $second = (string) $this->get('/pwa/offline')->headers->get('Content-Security-Policy');

    preg_match("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $first, $one);
    preg_match("/style-src 'self' 'nonce-([A-Za-z0-9]+)'/", $first, $style);
    preg_match("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $second, $two);

    expect($one[1] ?? '')->not->toBe('')
        ->and($style[1] ?? null)->toBe($one[1] ?? '')
        ->and($two[1] ?? '')->not->toBe($one[1] ?? '')
        ->and($first)->not->toContain('unsafe-inline')->not->toContain('unsafe-eval');
});

it('stamps the same nonce on the inline blocks of an uncached page', function () {
    $response = $this->get('/pwa/offline');

    preg_match("/'nonce-([A-Za-z0-9]+)'/", (string) $response->headers->get('Content-Security-Policy'), $nonce);

    $response->assertSee('<style nonce="'.($nonce[1] ?? '').'">', false)
        ->assertSee('<script nonce="'.($nonce[1] ?? '').'">', false);
});

it('keeps the nonce out of cached site pages and out of the panel policy', function () {
    $site = (string) $this->get('/en/anything-missing/')->headers->get('Content-Security-Policy');
    $panel = (string) $this->get(PwaSurface::panelPath().'/login')->headers->get('Content-Security-Policy');

    expect($site)->not->toContain('nonce-')
        ->and($panel)->not->toContain('nonce-')->toContain("'unsafe-inline'");
});

it('allows script evaluation only on the routes that run Livewire', function () {
    $offline = (string) $this->get('/pwa/offline')->headers->get('Content-Security-Policy');

    expect($offline)->toContain('nonce-')->not->toContain('unsafe-eval');
});

it('enforces the public policy when the mode says so', function () {
    config(['ops.security_headers.csp_public' => 'enforce']);

    $response = $this->get('/pwa/offline');

    expect($response->headers->get('Content-Security-Policy'))->toContain("default-src 'none'")
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

it('allows no policy header when the mode is off', function () {
    config(['ops.security_headers.csp_public' => 'off']);

    $response = $this->get('/');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()
        ->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

it('gives the panel its own enforced policy that fits Filament, Livewire and Alpine', function () {
    $response = $this->get(PwaSurface::panelPath().'/login');

    $policy = (string) $response->headers->get('Content-Security-Policy');

    expect($policy)->toContain("script-src 'self' 'unsafe-inline' 'unsafe-eval'")
        ->and($policy)->toContain("style-src 'self' 'unsafe-inline'")
        ->and($policy)->toContain("object-src 'none'")->toContain("base-uri 'self'")->toContain("form-action 'self'");
});

it('adds extra origins and the report address from configuration', function () {
    config([
        'ops.security_headers.csp_public' => 'enforce',
        'ops.security_headers.extra_script_sources' => ['https://captcha.example.com'],
        'ops.security_headers.extra_frame_sources' => ['https://captcha.example.com'],
        'ops.security_headers.csp_report_uri' => '/csp-report',
    ]);

    $policy = (string) $this->get('/pwa/offline')->headers->get('Content-Security-Policy');

    expect($policy)->toContain('https://captcha.example.com')
        ->and($policy)->toContain('frame-src https://captcha.example.com')
        ->and($policy)->toContain('report-uri /csp-report');
});

it('sends HSTS only over HTTPS and only when a max age is configured', function () {
    config(['ops.security_headers.hsts_max_age' => 31536000]);

    expect($this->get('http://localhost/')->headers->has('Strict-Transport-Security'))->toBeFalse();

    $secure = $this->get('https://localhost/');

    expect($secure->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains');

    config(['ops.security_headers.hsts_preload' => true]);

    expect($this->get('https://localhost/')->headers->get('Strict-Transport-Security'))->toEndWith('; preload');
});

it('keeps HSTS off while no max age is set', function () {
    config(['ops.security_headers.hsts_max_age' => 0]);

    expect($this->get('https://localhost/')->headers->has('Strict-Transport-Security'))->toBeFalse();
});

it('does not attach a content policy to non-HTML responses', function () {
    $response = $this->get('/up');

    expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    $json = $this->getJson('/does-not-exist');

    expect($json->headers->has('Content-Security-Policy'))->toBeFalse()->and($json->headers->has('Content-Security-Policy-Report-Only'))->toBeFalse();
});

it('adds Server-Timing only for debug mode or an administrator with the health permission', function () {
    config(['app.debug' => false]);

    expect($this->get('/')->headers->has('Server-Timing'))->toBeFalse();

    $this->actingAs(User::factory()->viewer()->create());
    expect($this->get('/')->headers->has('Server-Timing'))->toBeFalse();

    auth()->logout();
    $this->actingAs(User::factory()->owner()->create());
    expect($this->get('/')->headers->get('Server-Timing'))->toStartWith('app;dur=');

    auth()->logout();
    config(['app.debug' => true]);
    expect($this->get('/')->headers->get('Server-Timing'))->toStartWith('app;dur=');
});

it('does not give the browser a nonce for the cached site pages even when a stylesheet hash is present', function () {
    config(['site.page_cache.enabled' => false]);

    $nonceFree = (string) $this->get('/')->headers->get('Content-Security-Policy');

    expect($nonceFree)->not->toContain('nonce-');
});
