<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\FormSubmission;
use App\Models\User;
use App\Services\Ops\Deploy\EnvChecker;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Site\SiteFixtures;
use Tests\Support\Security\Payloads;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| HTTP sertleştirme: güvenlik başlıkları, CSP, HSTS, çerez bayrakları, CSRF, oturum yenileme, açık yönlendirme ve
| üretim ortamı yapılandırması. Başlıklar tek ara katmandan (`SecurityHeaders`) geldiği için her yanıt türü sınanır.
*/

/** Her yanıtta bulunması gereken temel başlıklar. */
const BASELINE_HEADERS = ['X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'SAMEORIGIN', 'Cross-Origin-Opener-Policy' => 'same-origin'];

it('adds the baseline security headers to every kind of response, including errors', function (string $path) {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    $response = $this->get($path);

    foreach (BASELINE_HEADERS as $name => $value) {
        expect($response->headers->get($name))->toBe($value, "{$path} lacks {$name}");
    }

    expect($response->headers->has('Referrer-Policy'))->toBeTrue()
        ->and($response->headers->has('Permissions-Policy'))->toBeTrue()
        ->and($response->headers->has('X-Powered-By'))->toBeFalse();
})->with(['/contact/', '/admin/login', '/support', '/status', '/api/v1/ping', '/api/v1/me', '/does-not-exist', '/manifest.webmanifest', '/sw.js', '/robots.txt', '/sitemap.xml', '/hooks/payments/stripe']);

it('keeps framing, plugin content and base-uri hijacking closed in the content security policies', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    config(['ops.security_headers.csp_public' => 'enforce', 'ops.security_headers.csp_panel' => 'enforce']);

    foreach (['/pwa/offline' => 'public', '/admin/login' => 'panel'] as $path => $surface) {
        $csp = (string) $this->get($path)->headers->get('Content-Security-Policy');

        expect($csp)->toContain("object-src 'none'")->toContain("base-uri 'self'")->toContain('frame-ancestors')->not->toContain('script-src *')
            ->and($csp)->not->toMatch('/script-src[^;]*\s(https?:)?\/\/\*/');

        if ($surface === 'public') {
            // Herkese açık sitede betik için satır içi/eval izni olmamalı (yalnız panelde Livewire/Alpine gerektirir).
            expect($csp)->not->toMatch("/script-src[^;]*'unsafe-(inline|eval)'/");
        }
    }
});

it('writes the content security policy only to HTML responses and honors the off/report-only modes', function () {
    config(['ops.security_headers.csp_public' => 'off']);
    expect($this->get('/api/v1/ping')->headers->has('Content-Security-Policy'))->toBeFalse();

    config(['ops.security_headers.csp_public' => 'report-only']);
    $response = $this->get('/pwa/offline');

    expect($response->headers->has('Content-Security-Policy'))->toBeFalse()->and($response->headers->has('Content-Security-Policy-Report-Only'))->toBeTrue();
});

it('sends HSTS only over https and only when a max-age is configured', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    config(['ops.security_headers.hsts_max_age' => 31536000]);

    expect($this->get('https://localhost/contact/')->headers->get('Strict-Transport-Security'))->toContain('max-age=31536000')->toContain('includeSubDomains')
        ->and($this->get('http://localhost/contact/')->headers->has('Strict-Transport-Security'))->toBeFalse();

    config(['ops.security_headers.hsts_max_age' => 0]);
    expect($this->get('https://localhost/contact/')->headers->has('Strict-Transport-Security'))->toBeFalse();
});

it('marks sensitive pages and API answers as non-cacheable and non-indexable', function (string $path) {
    $response = $this->get($path);

    expect((string) $response->headers->get('Cache-Control'))->toMatch('/no-store|no-cache|private/')
        ->and((string) $response->headers->get('X-Robots-Tag'))->toContain('noindex');
})->with(['/admin/login', '/support', '/api/v1/ping', '/giris/']);

it('does not use a permissive cross-origin policy on authenticated API endpoints', function () {
    // Başka kökenden (Origin) gelen kimlik bilgili istek; yanıt o kökene kimlik bilgisi izni vermemeli.
    $response = $this->getJson('/api/v1/me', ['Origin' => 'https://evil.example']);

    expect($response->headers->get('Access-Control-Allow-Credentials'))->not->toBe('true')
        ->and($response->headers->get('Access-Control-Allow-Origin'))->not->toBe('https://evil.example');
});

it('sets HttpOnly and SameSite on the session cookie and no cookies on token endpoints', function () {
    $cookies = $this->get('/admin/login')->headers->getCookies();
    $session = collect($cookies)->first(fn ($cookie) => str_contains($cookie->getName(), 'session'));

    expect($session)->not->toBeNull()->and($session->isHttpOnly())->toBeTrue()->and(strtolower((string) $session->getSameSite()))->toBeIn(['lax', 'strict']);
    expect($this->getJson('/api/v1/ping')->headers->getCookies())->toBe([])
        ->and($this->postJson('/'.config('licensing.route_prefix').'/check', [])->headers->getCookies())->toBe([]);
});

describe('csrf and session', function () {
    beforeEach(function () {
        // Test çalıştırıcısı CSRF doğrulamasını varsayılan olarak atlar; gerçek davranışı sınamak için açılır.
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app->make('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    });

    it('rejects every cookie-session POST route without a CSRF token and never rejects token/signature routes for it', function () {
        $csrfRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('POST', $route->methods(), true)
                && in_array('web', $route->gatherMiddleware(), true)
                && ! str_starts_with($route->uri(), 'livewire')
                && ! str_contains($route->uri(), 'filament')
                && ! str_starts_with($route->uri(), 'status/') // oturumsuz, imzalı durum sayfası uçları
                && $route->uri() !== 'status/subscriptions'
                && $route->uri() !== 'csp-report' // tarayıcı ihlal raporu çerez/CSRF jetonu taşıyamaz; yanıt gövdesiz ve hız sınırlı
                && ! str_starts_with($route->uri(), 'preferences/') // oturumsuz, imzalı bağlantı korur (RFC 8058 tek tık çıkış CSRF jetonu taşıyamaz); imzasız istek 403
                && ! in_array($route->uri(), ['forms/{form}', '{siteLocale}/forms/{form}'], true) // oturumsuz form: CSRF yerine imzalı belirteç (aşağıda sınanır)
                && $route->uri() !== 'broadcasting/auth'); // çerçeve CSRF'yi bilerek kapatır; kanal yetkisi kullanıcı oturumuyla verilir (aşağıda sınanır)

        expect($csrfRoutes->count())->toBeGreaterThan(5);

        foreach ($csrfRoutes as $route) {
            $uri = preg_replace('/\{[^}]+\}/', '01ARZ3NDEKTSV4RRFFQ69G5FAV', $route->uri());
            $status = $this->post('/'.$uri, [])->getStatusCode();

            expect($status)->toBe(419, "POST /{$route->uri()} answered {$status} without a CSRF token");
        }
    });

    it('never hands a guest a channel authorization signature', function () {
        $response = $this->post('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => 'private-App.Models.User.1']);

        expect($response->getContent())->not->toContain('"auth"');
    });

    it('stores no site form submission without a valid signed form token, even though the form is session-less', function () {
        SiteFixtures::everywhere(PageKind::Contact, 'contact');
        $payload = ['name' => 'Eve', 'email' => 'eve@example.test', 'message' => 'A sufficiently long message body.', 'consent' => '1'];

        foreach ([[], ['form_token' => 'forged.token.value'], ['form_token' => str_repeat('A', 120)]] as $extra) {
            $this->post('/forms/contact', [...$payload, ...$extra]);
        }

        expect(FormSubmission::query()->count())->toBe(0);
    });

    it('does not require CSRF on stateless API, license and webhook endpoints and does not start a session there', function () {
        foreach (['/'.config('licensing.route_prefix').'/check', '/hooks/payments/stripe', '/api/support/v1/tickets/status'] as $path) {
            $response = $this->postJson($path, []);

            expect($response->getStatusCode())->not->toBe(419, $path)->and($response->headers->getCookies())->toBe([], $path);
        }
    });

    it('invalidates the session and rotates the token on logout', function () {
        $user = User::factory()->owner()->create();
        $this->actingAs($user);
        $this->get('/admin')->assertOk();
        $before = session()->token();

        $this->post('/admin/logout', ['_token' => $before])->assertRedirect();

        expect(auth()->guard()->check())->toBeFalse()->and(session()->token())->not->toBe($before);
    });

    it('does not accept a session identifier supplied in the URL or a forged cookie as authentication', function () {
        $this->get('/admin?PHPSESSID=abc123&session_id=abc123')->assertRedirect();
        $this->withUnencryptedCookie(config('session.cookie'), 'forged-session-id')->get('/admin')->assertRedirect();
    });
});

it('never redirects off-site because of a user-supplied redirect parameter', function (string $parameter, string $target) {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');
    $paths = ['/', '/contact/', '/admin/login', '/support', '/giris/', '/checkout', '/status', '/forms/thanks/contact/', '/en/search/'];

    $offsite = [];

    foreach ($paths as $path) {
        $response = $this->get($path.'?'.http_build_query([$parameter => $target]));

        expect($response->getStatusCode())->toBeLessThan(500, "{$path}?{$parameter}= failed");

        if ($response->isRedirection()) {
            $location = (string) $response->headers->get('Location');
            $host = parse_url($location, PHP_URL_HOST);
            $local = $host === null || $host === request()->getHost() || str_ends_with((string) $host, 'localhost') || $host === parse_url(config('app.url'), PHP_URL_HOST);

            if (! $local || str_contains($location, 'evil.example')) {
                $offsite[] = "{$path}?{$parameter}= redirected to {$location}";
            }
        }
    }

    expect($offsite)->toBe([]);
})->with(function () {
    foreach (['redirect', 'return', 'return_to', 'next', 'url', 'continue', 'to', 'callback', 'redirect_uri', 'lang', 'locale'] as $parameter) {
        foreach (['https://evil.example/x', '//evil.example/x', '/\\evil.example', 'javascript:alert(1)', 'https:evil.example', "/\r\nLocation: https://evil.example"] as $target) {
            yield [$parameter, $target];
        }
    }
});

it('keeps response-splitting characters out of redirect headers', function () {
    // Oturumsuz `/admin` isteği girişe yönlendirilir; girdi bu yönlendirme yanıtının başlıklarına sızmamalı.
    $response = $this->get('/admin?x='.urlencode("a\r\nSet-Cookie: injected=1"));

    expect($response->isRedirection())->toBeTrue();

    foreach ($response->headers->allPreserveCase() as $name => $values) {
        expect($name)->not->toContain('injected');

        foreach ($values as $value) {
            expect((string) $value)->not->toMatch('/[\r\n]/');
        }
    }

    expect((string) $response->headers->get('Set-Cookie'))->not->toContain('injected');
});

describe('production configuration', function () {
    it('ships a production environment template that passes the production checker flags', function () {
        $template = file_get_contents(base_path('deploy/env.production.example'));
        $env = EnvChecker::parse($template);

        expect($env['APP_ENV'])->toBe('production')
            ->and(filter_var($env['APP_DEBUG'], FILTER_VALIDATE_BOOLEAN))->toBeFalse()
            ->and(filter_var($env['SESSION_SECURE_COOKIE'], FILTER_VALIDATE_BOOLEAN))->toBeTrue()
            ->and((int) $env['HSTS_MAX_AGE'])->toBeGreaterThan(0)
            ->and($env['TRUSTED_PROXIES'] ?? '')->not->toBe('*')
            ->and(strtolower($env['LOG_LEVEL']))->not->toBeIn(['debug', 'info']);
    });

    it('flags an insecure production environment (debug on, insecure cookies, wildcard proxies, no HSTS)', function () {
        $results = (new EnvChecker)->check(['APP_ENV' => 'production', 'APP_DEBUG' => 'true', 'SESSION_SECURE_COOKIE' => 'false', 'TRUSTED_PROXIES' => '*', 'HSTS_MAX_AGE' => '0', 'APP_URL' => 'http://example.test', 'APP_KEY' => 'x']);
        $failed = collect($results)->filter(fn ($result) => $result->status !== 'ok')->pluck('subject')->all();

        expect($failed)->toContain('APP_DEBUG')->toContain('SESSION_SECURE_COOKIE')->toContain('TRUSTED_PROXIES')->toContain('APP_URL')->toContain('APP_KEY');
    });

    it('keeps the development env example local and apart from the production template', function () {
        // `.env.example` geliştirme içindir; üretime özgü güvenlik değerleri yalnız deploy şablonunda bulunur.
        $example = EnvChecker::parse(file_get_contents(base_path('.env.example')));
        $production = EnvChecker::parse(file_get_contents(base_path('deploy/env.production.example')));

        expect($example['APP_ENV'] ?? '')->toBe('local')
            ->and($production['APP_ENV'] ?? '')->toBe('production')
            ->and(filter_var($example['SESSION_SECURE_COOKIE'] ?? 'false', FILTER_VALIDATE_BOOLEAN))->toBeFalse();
    });
});

it('contains no real secret material in the environment templates', function (string $file) {
    $contents = file_get_contents(base_path($file));

    foreach (Payloads::leakPatterns() as $pattern) {
        expect(preg_match($pattern, $contents))->toBe(0, "{$file} matches {$pattern}");
    }
})->with(['.env.example', 'deploy/env.production.example']);
