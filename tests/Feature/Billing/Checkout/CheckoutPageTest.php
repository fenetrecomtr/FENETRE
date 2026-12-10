<?php

use App\Enums\Cms\PageKind;
use App\Models\Billing\Order;
use App\Services\Billing\Gateways\FakeGateway;
use App\Site\Forms\FormToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Site\SiteFixtures;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\Billing\CheckoutHelpers;

beforeEach(function () {
    config([
        'billing.oss.enabled' => false,
        'billing.seller_country' => 'TR',
        'billing.gateway_routes' => ['fake' => ['TRY', 'EUR', 'USD']],
        'billing.checkout.turnstile.site_key' => null,
        'billing.checkout.turnstile.secret_key' => null,
        'billing.checkout.turnstile.required' => false,
    ]);
    FakeGateway::reset();
    BillingFixtures::taxRate('TR', '20.0000');
    BillingFixtures::taxRate('DE', '19.0000');
    $this->plan = BillingFixtures::plan('pro', ['TRY' => ['monthly' => '1000.00', 'yearly' => '10000.00'], 'EUR' => ['monthly' => '30.00']]);
    $this->module = BillingFixtures::module('crm', ['TRY' => ['monthly' => '200.00']]);
    $this->plan->forceFill(['is_purchasable' => true])->save();
    $this->module->forceFill(['is_purchasable' => true])->save();
});

it('renders the checkout form with the offer, a server-side summary and the expected total', function () {
    $response = $this->get('/checkout?plan=pro&currency=TRY&period=monthly&lang=tr');

    $response->assertOk()
        ->assertSee('name="plan"', false)
        ->assertSee('value="pro"', false)
        ->assertSee('name="modules[]"', false)
        ->assertSee('name="expected_total" value="1200.0000"', false)
        ->assertSee('name="checkout_token"', false)
        ->assertSee('name="rendered_at"', false)
        ->assertSee('name="website"', false)
        ->assertSee('action="'.route('billing.checkout.store').'"', false);

    // Para tutarı yerel biçimde yazılır (1000 TRY + yüzde 20 vergi).
    expect($response->getContent())->toContain('1.200,00');
});

it('is private, never indexed and carries no inline style or script', function () {
    $response = $this->get('/checkout?plan=pro');

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertSee('<meta name="robots" content="noindex,nofollow,noarchive">', false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    $html = $response->getContent();
    // Çalıştırılabilir satır içi betik yoktur; yalnız veri blokları (`application/json`) bulunabilir.
    expect($html)->not->toMatch('/\sstyle=/')
        ->and(preg_match_all('#<script(?![^>]*\ssrc=)(?![^>]*type="application/json")[^>]*>#i', $html))->toBe(0);
});

it('uses the site chrome with a skip link and a main landmark', function () {
    $this->get('/checkout?plan=pro')
        ->assertOk()
        ->assertSee('<main id="main"', false)
        ->assertSee('class="ui-skip-link', false)
        ->assertSee('<header', false)
        ->assertSee('<footer', false);
});

it('records the quoted funnel event once when the form opens, not on every refresh', function () {
    $this->get('/checkout?plan=pro&currency=TRY&period=monthly')->assertOk();

    expect(Activity::query()->where('log_name', 'billing_conversion')->where('event', 'checkout_quoted')->count())->toBe(1);

    // Özeti güncelleyip dönmek (eski girdiyle yeniden çizim) ikinci kez saymaz.
    $this->followingRedirects()
        ->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['action' => 'preview']))
        ->assertOk();

    expect(Activity::query()->where('log_name', 'billing_conversion')->where('event', 'checkout_quoted')->count())->toBe(1);
});

it('records no quoted event when nothing can be quoted', function () {
    $this->plan->forceFill(['is_purchasable' => false])->save();

    $this->get('/checkout')->assertOk();

    expect(Activity::query()->where('event', 'checkout_quoted')->count())->toBe(0);
});

it('shows an empty state when no plan can be bought', function () {
    $this->plan->forceFill(['is_purchasable' => false])->save();

    $this->get('/checkout?lang=en')->assertOk()->assertSee(__('site_checkout.empty.title', [], 'en'))->assertSee(__('site_checkout.empty.description', [], 'en'));
});

it('falls back to a sellable plan, currency and period for unknown selections', function () {
    $this->get('/checkout?plan=ghost&currency=XXX&period=weekly')
        ->assertOk()
        ->assertSee('name="expected_total" value="1200.0000"', false)
        ->assertDontSee('value="ghost"', false);
});

it('keeps the cart price server-side: array or oversized input never breaks the form', function () {
    $this->get('/checkout?plan[]=pro&country[]=TR&coupon[]=x&modules=crm&tax_id[a]=1')->assertOk();
});

it('adds an optional module to the server-computed total', function () {
    $this->get('/checkout?plan=pro&currency=TRY&period=monthly&modules[]=crm')
        ->assertOk()
        ->assertSee('name="expected_total" value="1440.0000"', false)
        ->assertSee('value="crm" checked', false);
});

it('applies the reverse charge to a verified EU business and shows the note', function () {
    Http::fake(['*vat/*' => Http::response(['isValid' => true, 'userError' => 'VALID'])]);
    $this->plan->prices()->firstOrCreate(['currency' => 'EUR', 'billing_period' => 'monthly'], ['amount' => '30.00']);

    $this->get('/checkout?plan=pro&currency=EUR&period=monthly&country=DE&invoice_type=corporate&tax_id=DE123456789')
        ->assertOk()
        ->assertSee('name="expected_total" value="30.0000"', false)
        ->assertSee(__('billing.tax_notes.reverse_charge'), false);
});

it('ignores a tax number entered for an individual invoice', function () {
    $response = $this->get('/checkout?plan=pro&invoice_type=individual&tax_id=1234567891');

    $response->assertOk()->assertDontSee('checkout-tax-id-error');
    expect($response->getContent())->toMatch('/data-checkout-tax[^>]*hidden/');
});

it('shows the tax fields for a corporate invoice', function () {
    $html = $this->get('/checkout?plan=pro&invoice_type=corporate')->assertOk()->getContent();

    expect($html)->not->toMatch('/data-checkout-tax[^>]*hidden/');
});

it('treats a form that arrives with a tax number but no invoice type as corporate', function () {
    $html = $this->get('/checkout?plan=pro&tax_id=1234567890')->assertOk()->getContent();

    expect($html)->not->toMatch('/data-checkout-tax[^>]*hidden/')
        ->and($html)->toContain('value="1234567890"');
});

it('does not send an individual buyer tax number to the order', function () {
    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['invoice_type' => 'individual', 'tax_id' => '1234567891', 'tax_office' => 'Kadıköy']))
        ->assertStatus(303);

    $order = Order::query()->sole();
    expect($order->bill_tax_id)->toBeNull()->and($order->bill_tax_office)->toBeNull();
});

it('still validates the tax number of a corporate buyer', function () {
    $this->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['invoice_type' => 'corporate', 'tax_id' => '1234567891']))
        ->assertSessionHasErrors('tax_id');

    expect(Order::query()->count())->toBe(0);
});

it('renders validation errors as a summary linked to the fields and keeps the input', function () {
    $response = $this->from(route('billing.checkout'))->followingRedirects()->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['name' => '', 'accept_terms' => '']));

    $response->assertOk()
        ->assertSee('data-checkout-errors', false)
        ->assertSee('href="#checkout-name"', false)
        ->assertSee('href="#checkout-accept-terms"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('value="alici@example.test"', false);
});

it('shows a rejected coupon next to the summary and still quotes without it', function () {
    $this->get('/checkout?plan=pro&coupon=NOPE')
        ->assertOk()
        ->assertSee(__('billing.enums.coupon_rejection.not_found'))
        ->assertSee('name="expected_total" value="1200.0000"', false);
});

it('shows a failed order error on the form after a rejected placement', function () {
    $this->followingRedirects()
        ->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['expected_total' => '1.0000']))
        ->assertOk()
        ->assertSee(__('billing_checkout.errors.price_changed'));
});

it('keeps the flow token after a rejected placement so a retry cannot open a second order', function () {
    $token = (string) Str::ulid();

    $html = $this->followingRedirects()
        ->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['checkout_token' => $token, 'expected_total' => '1.0000']))
        ->getContent();

    expect($html)->toContain('name="checkout_token" value="'.$token.'"');
});

it('renders the Turnstile widget with the configured site key', function () {
    config(['billing.checkout.turnstile.site_key' => 'site-key-1', 'billing.checkout.turnstile.secret_key' => 'secret-1']);

    $this->get('/checkout?plan=pro')
        ->assertOk()
        ->assertSee('class="cf-turnstile" data-sitekey="site-key-1"', false)
        ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false);
});

it('closes the form when bot protection is required but not configured', function () {
    config(['billing.checkout.turnstile.required' => true]);

    $html = $this->get('/checkout?plan=pro&lang=en')->assertOk()->assertSee('The checkout form is closed', false)->getContent();

    expect($html)->toMatch('/<button[^>]*disabled="disabled"[^>]*value="place"/s');
});

it('disables the payment button when the quote is blocked', function () {
    $html = $this->get('/checkout?plan=pro&country=FR&invoice_type=individual&lang=en')->assertOk()->getContent();

    expect($html)->toMatch('/<button[^>]*disabled="disabled"[^>]*value="place"/s');
});

it('translates the form into every supported language', function (string $locale, string $heading) {
    $this->get('/checkout?plan=pro&lang='.$locale)
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'"', false)
        ->assertSee($heading);
})->with([
    'tr' => ['tr', 'Ödeme'],
    'en' => ['en', 'Checkout'],
    'de' => ['de', 'Bestellübersicht'],
    'fr' => ['fr', 'Récapitulatif de la commande'],
    'nl' => ['nl', 'Besteloverzicht'],
]);

it('remembers the chosen language in the session for the next visit', function () {
    $this->get('/checkout?plan=pro&lang=de')->assertOk();

    $this->get('/checkout?plan=pro')->assertOk()->assertSee('<html lang="de"', false);
});

it('offers language switch links that keep the plan selection but no personal data', function () {
    $html = $this->get('/checkout?plan=pro&period=monthly&currency=TRY&lang=tr&name=Ali&email=ali@example.test&coupon=SECRET')->assertOk()->getContent();

    preg_match_all('/href="(\/checkout\?lang=[^"]*)"/', $html, $matches);

    expect($html)->toContain('/checkout?lang=en&amp;plan=pro')
        ->and($matches[1])->not->toBeEmpty();

    // Parametre sırasından bağımsız: hiçbir dil bağlantısı ad ya da e-posta taşımaz (kupon seçimin parçası olarak korunur).
    foreach ($matches[1] as $href) {
        expect($href)->not->toContain('name=')->not->toContain('email=')->not->toContain('ali@')->not->toContain('ali%40');
    }
});

it('returns the refreshed summary parts for the script from the server calculation', function () {
    $response = $this->postJson(route('billing.checkout.summary'), ['plan' => 'pro', 'currency' => 'EUR', 'period' => 'monthly', 'country' => 'TR', 'lang' => 'en']);

    $response->assertOk()->assertJsonStructure(['parts' => ['summary', 'modules', 'currency', 'periods']]);

    $parts = $response->json('parts');
    expect($parts['summary'])->toContain('name="expected_total" value="36.0000"')
        ->and($parts['periods'])->toContain('value="monthly" checked')
        ->and($parts['periods'])->not->toContain('value="yearly"')
        ->and($parts['currency'])->toContain('<option value="EUR" selected>');
});

it('does not write anything when the summary is refreshed', function () {
    $this->postJson(route('billing.checkout.summary'), ['plan' => 'pro', 'currency' => 'TRY', 'period' => 'monthly', 'country' => 'TR', 'coupon' => 'NOPE'])->assertOk();

    expect(Order::query()->count())->toBe(0)
        ->and(Activity::query()->where('log_name', 'billing_conversion')->count())->toBe(0);
});

it('ignores unknown module codes when the summary is refreshed', function () {
    $parts = $this->postJson(route('billing.checkout.summary'), ['plan' => 'pro', 'modules' => ['crm', 'unknown'], 'currency' => 'TRY', 'period' => 'monthly', 'country' => 'TR'])
        ->assertOk()
        ->json('parts');

    expect($parts['summary'])->toContain('value="1440.0000"');
});

it('keeps the honeypot out of sight, out of the tab order and away from autofill', function () {
    $html = $this->get('/checkout?plan=pro')->assertOk()->getContent();

    expect($html)->toContain('<div class="ui-sr-only" aria-hidden="true">')
        ->toMatch('/name="'.preg_quote(FormToken::HONEYPOT, '/').'"\s+tabindex="-1"\s+autocomplete="off"/');
});

it('offers pricing and contact actions in every language when no plan can be bought', function (string $locale) {
    $this->plan->forceFill(['is_purchasable' => false])->save();
    SiteFixtures::everywhere(PageKind::Pricing, 'pricing');
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $this->get('/checkout?lang='.$locale)
        ->assertOk()
        ->assertSee(__('site_checkout.empty.pricing', [], $locale))
        ->assertSee(__('site_checkout.empty.contact', [], $locale))
        ->assertSee('ui-breadcrumb', false)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('prints the hidden stale-summary warning outside the refreshed summary and titles a failed order', function () {
    $this->get('/checkout?plan=pro')->assertOk()->assertSee('data-checkout-stale', false)->assertSee(__('site_checkout.summary.stale'));

    $this->followingRedirects()->from(route('billing.checkout'))->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['name' => '']))
        ->assertSee('ui-error-summary', false)
        ->assertSee('<title>'.__('ds_primitives.error_prefix'), false);
});

it('puts the terms consent right before the pay button, bound to the form from the summary card', function () {
    $html = (string) $this->get('/checkout?plan=pro')->assertOk()->getContent();

    expect(preg_match('/<input[^>]*id="checkout-accept-terms"[^>]*>/', $html, $consent))->toBe(1)
        ->and($consent[0])->toContain('form="checkout-form"')->toContain('name="accept_terms"');

    // DOM sırası = görsel sıra: özet başlığı, özet tutarları, koşul onayı, düğmeler.
    $positions = array_map(fn (string $needle): int|false => strpos($html, $needle), ['id="checkout-summary-title"', 'data-checkout-part="summary"', 'id="checkout-accept-terms"', 'data-checkout-part="actions"', 'data-checkout-place']);
    $sorted = $positions;
    sort($sorted);

    expect($positions)->not->toContain(false)->toBe($sorted);
});

it('uses the plain page heading of the other utility pages', function () {
    $this->get('/checkout?plan=pro')->assertOk()->assertSee('class="ui-page-header" data-variant="default"', false);
});
