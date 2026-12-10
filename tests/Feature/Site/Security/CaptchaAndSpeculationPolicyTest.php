<?php

use App\Enums\Cms\PageKind;
use App\Site\Settings\SiteSettings;
use App\Site\Settings\SpeculationRules;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Site\SiteFixtures;

/*
| Herkese açık İçerik Güvenliği Politikası: yapılandırılmış bot doğrulamasının kökeni kendiliğinden izinlenir, zorunlu ama
| yapılandırılmamış doğrulamada müşteri girişi kapalı görünür; ön getirme kuralları panel ayarına bağlıdır ve özetle izinlenir.
*/

beforeEach(function () {
    config([
        'api.turnstile.enabled' => false,
        'api.turnstile.site_key' => null,
        'billing.checkout.turnstile.site_key' => null,
        'billing.checkout.turnstile.secret_key' => null,
        'billing.checkout.turnstile.required' => false,
        'ops.security_headers.extra_script_sources' => [],
        'ops.security_headers.extra_frame_sources' => [],
    ]);
});

function publicPolicy(string $address = '/pwa/offline'): string
{
    return (string) test()->get($address)->headers->get('Content-Security-Policy');
}

it('allows the captcha origin only when a captcha is configured', function (array $settings) {
    expect(publicPolicy())->not->toContain('challenges.cloudflare.com')->toContain("frame-src 'none'");

    config($settings);

    expect(publicPolicy())->toContain('frame-src https://challenges.cloudflare.com;')
        ->toMatch('#script-src [^;]*https://challenges\.cloudflare\.com#');
})->with([
    'forms and support' => [['api.turnstile.enabled' => true, 'api.turnstile.site_key' => 'k']],
    'checkout and account screens' => [['billing.checkout.turnstile.site_key' => 'k', 'billing.checkout.turnstile.secret_key' => 's']],
]);

it('closes registration when the required captcha is not configured, but never the sign-in', function () {
    config(['billing.checkout.turnstile.required' => true]);

    $this->get('/en/register/')->assertOk()->assertSee(__('accounts.common.closed', [], 'en'));
    $this->get('/en/login/')->assertOk()->assertDontSee(__('accounts.common.closed', [], 'en'));
});

it('prints prefetch-only speculation rules when the setting is moderate and refreshes cached pages', function () {
    config(['site.page_cache.enabled' => true, 'site.page_cache.store' => 'array']);
    Cache::store('array')->flush();
    SiteFixtures::everywhere(PageKind::Home, '');

    // Ayar değişmeden önce sayfa önbellekten gelir ve kural içermez.
    $this->get('/')->assertHeader('X-Page-Cache', 'miss');
    $cached = $this->get('/')->assertHeader('X-Page-Cache', 'hit');

    expect($cached->getContent())->not->toContain('speculationrules');

    $settings = app(SiteSettings::class);
    $settings->speculation_rules = 'moderate';
    $settings->save();

    // Ayar kaydı önbelleği yeniler: ilk yanıt yeniden üretilir ve kuralı taşır.
    $response = $this->get('/')->assertHeader('X-Page-Cache', 'miss');
    preg_match('#<script type="speculationrules"[^>]*>(.*?)</script>#s', $response->getContent(), $match);
    $rules = json_decode($match[1] ?? '', true);

    expect(array_keys($rules ?? []))->toBe(['prefetch'])
        ->and($rules['prefetch'][0]['eagerness'])->toBe('moderate')
        ->and($rules['prefetch'][0]['where']['and'][0])->toBe(['href_matches' => '/*'])
        ->and($rules['prefetch'][0]['where']['and'][1]['not']['href_matches'])->toContain('/checkout', '/checkout/*', '/pay/*', '/billing/*', '/hesabim/*', '/account/*', '/support/*', '/status/*', '/forms/*', '/admin/*')
        ->and($rules['prefetch'][0]['where']['and'][2]['not']['selector_matches'])->toContain('[href*="?"]')
        // Gövde, CSP'de izinlenen özetle birebir aynıdır (önbellekli sayfada nonce yoktur).
        ->and((string) $response->headers->get('Content-Security-Policy'))->toContain("'sha256-".base64_encode(hash('sha256', $match[1], true))."'")
        ->and($match[1])->toBe(SpeculationRules::json());

    $settings->speculation_rules = 'off';
    $settings->save();

    $off = $this->get('/')->assertHeader('X-Page-Cache', 'miss');

    expect($off->getContent())->not->toContain('speculationrules');
});
