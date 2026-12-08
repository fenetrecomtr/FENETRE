<?php

use App\Services\Billing\Checkout\CheckoutLegalLinks;
use App\Services\Billing\Checkout\CheckoutReadiness;
use Database\Seeders\CmsDefaultContentSeeder;
use Database\Seeders\CmsSystemPagesSeeder;
use Tests\Support\Billing\BillingFixtures;

/*
| Ödeme yayın hazırlığı: onay metni yayımlanmış koşul/gizlilik sayfalarına her dilde bağlanır (ortam adresi üzerine yazar),
| etkin sağlayıcının yönlendirme kökeni CSP `form-action` yönergesine yapılandırmadan girer; eksik olan denetimde sorun olur.
*/

beforeEach(function () {
    config([
        'billing.checkout.turnstile.site_key' => null,
        'billing.checkout.turnstile.secret_key' => null,
        'billing.checkout.turnstile.required' => false,
        'billing.checkout.terms_url' => null,
        'billing.checkout.privacy_url' => null,
        'billing.gateways.stripe.secret_key' => null,
        'billing.gateways.iyzico.api_key' => null,
        'billing.gateways.iyzico.secret_key' => null,
        'billing.gateways.iyzico.redirect_origin' => null,
        'ops.security_headers.extra_form_action_sources' => [],
    ]);
});

function seedLegalPages(): void
{
    test()->seed(CmsSystemPagesSeeder::class);
    test()->seed(CmsDefaultContentSeeder::class);
}

it('links the published terms and privacy pages in every language on a clean installation', function (string $locale) {
    seedLegalPages();
    BillingFixtures::plan('pro')->forceFill(['is_purchasable' => true])->save();

    $links = app(CheckoutLegalLinks::class)->for($locale);
    $html = $this->get('/checkout?lang='.$locale)->assertOk()->getContent();

    expect($links['terms']?->href)->not->toBeNull()
        ->and($links['privacy']?->href)->not->toBeNull()
        ->and($html)->toContain('href="'.$links['terms']->href.'"')->toContain('href="'.$links['privacy']->href.'"');

    $this->get($links['terms']->href)->assertOk();
    $this->get($links['privacy']->href)->assertOk();
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('lets the environment address override the published page', function () {
    seedLegalPages();
    config(['billing.checkout.terms_url' => 'https://legal.example.org/terms']);

    expect(app(CheckoutLegalLinks::class)->for('en')['terms']->href)->toBe('https://legal.example.org/terms');
});

it('reports a missing legal page for every language until it is published', function () {
    expect(app(CheckoutReadiness::class)->problems())->toHaveCount(10);

    seedLegalPages();

    expect(app(CheckoutReadiness::class)->problems())->toBe([]);
});

it('derives the redirect origin of the active provider into the form-action directive', function (array $settings, string $origin) {
    config($settings);

    expect((string) $this->get('/pwa/offline')->headers->get('Content-Security-Policy'))->toContain("form-action 'self' {$origin};");
})->with([
    'stripe' => [['billing.gateway_routes' => ['stripe' => ['EUR']], 'billing.gateways.stripe.secret_key' => 'sk_test_x'], 'https://checkout.stripe.com'],
    'iyzico sandbox' => [['billing.gateway_routes' => ['iyzico' => ['TRY']], 'billing.gateways.iyzico.api_key' => 'a', 'billing.gateways.iyzico.secret_key' => 'b', 'billing.gateways.iyzico.base_url' => 'https://sandbox-api.iyzipay.com'], 'https://sandbox-cpp.iyzipay.com'],
    'iyzico override' => [['billing.gateway_routes' => ['iyzico' => ['TRY']], 'billing.gateways.iyzico.api_key' => 'a', 'billing.gateways.iyzico.secret_key' => 'b', 'billing.gateways.iyzico.redirect_origin' => 'https://pay.example.org/path'], 'https://pay.example.org'],
]);

it('keeps form-action closed without an active provider and reports an origin it cannot derive', function () {
    seedLegalPages();
    config(['billing.gateway_routes' => ['stripe' => ['EUR']]]);

    expect((string) $this->get('/pwa/offline')->headers->get('Content-Security-Policy'))->toContain("form-action 'self';");

    config(['billing.gateway_routes' => ['iyzico' => ['TRY']], 'billing.gateways.iyzico.api_key' => 'a', 'billing.gateways.iyzico.secret_key' => 'b', 'billing.gateways.iyzico.base_url' => 'https://gateway.example.org']);

    expect(app(CheckoutReadiness::class)->problems())->toBe([__('billing_gateways.config.redirect_origin_missing', ['gateway' => 'iyzico'])]);
});

it('fails the pre-launch configuration check until every language has its legal pages', function () {
    config(['billing.gateway_routes' => []]);

    $this->artisan('billing:check-config')
        ->expectsOutputToContain(__('billing_gateways.config.legal_missing', ['document' => __('billing_gateways.config.documents.terms'), 'locale' => 'tr']))
        ->assertFailed();

    seedLegalPages();

    $this->artisan('billing:check-config')->expectsOutputToContain(__('billing_gateways.config.ok'))->assertSuccessful();
});
