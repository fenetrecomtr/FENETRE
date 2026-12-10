<?php

use App\Models\Billing\BillingProfile;
use App\Models\Billing\Invoice;
use App\Models\License;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Portal\PortalProfileChangedMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\Support\DummyPdf;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;

/** Müşteri alanı arayüzü: sekmeler, lisans listesi, fatura belgesi, diller ve mobil sekme çubuğu. */
beforeEach(function () {
    FakeGateway::reset();
    PurchaseScenario::captureNotifications();
    $this->scenario = new PurchaseScenario;
    $this->scenario->plan->forceFill(['is_purchasable' => true])->save();
    ['subscription' => $this->subscription, 'payment' => $this->payment] = $this->scenario->purchase();
    $this->customer = $this->scenario->customer->refresh();
    $this->invoice = Invoice::query()->findOrFail($this->payment->invoice_id);
    Accounts::actingAsCustomer($this->customer);
});

/** Müşteri alanının sekme adresleri (hesabın dilinde). */
function portalTabs(string $locale = 'tr'): array
{
    return [
        'overview' => Accounts::area('home', $locale),
        'licenses' => Accounts::area('licenses', $locale),
        'subscription' => Accounts::area('subscription', $locale),
        'invoices' => Accounts::area('invoices', $locale),
        'history' => Accounts::area('history', $locale),
        'profile' => Accounts::area('profile', $locale),
    ];
}

it('renders every tab with the account chrome', function (string $tab) {
    $response = $this->get(portalTabs()[$tab])->assertOk();

    $response->assertSee('noindex', false)
        ->assertSee(__('site_customer_area.nav.'.$tab))
        ->assertSee($this->customer->name);
})->with(['overview', 'licenses', 'subscription', 'invoices', 'history', 'profile']);

it('renders a bottom tab bar and a sidebar with all six tabs', function () {
    $html = $this->get(portalTabs()['overview'])->assertOk()->getContent();

    expect($html)->toContain('ui-tabbar')->toContain('ui-sidebar');

    foreach (['overview', 'licenses', 'subscription', 'invoices', 'history', 'profile'] as $tab) {
        expect($html)->toContain(__('site_customer_area.nav.'.$tab));
    }
});

it('prints short names in the bottom tab bar and keeps the full names in the sidebar', function () {
    $html = $this->get(portalTabs()['overview'])->assertOk()->getContent();
    $locale = app()->getLocale();
    preg_match('/<nav[^>]*class="ui-tabbar[^>]*>.*?<\/nav>/s', $html, $bar);

    // Kısa adlar tek satırlık tek parçadır (sözcük ortasından bölünmez).
    expect($bar[0] ?? '')->toMatch('/class="ui-tabbar-label"\s+data-nowrap/')
        ->toContain(__('site_customer_area.tab_labels.subscription', [], $locale))
        ->not->toContain(__('site_customer_area.nav.subscription', [], $locale));
    expect($html)->toContain(__('site_customer_area.nav.subscription', [], $locale));
});

it('lists the customer licenses masked with a JS-less full key and hides another customer\'s license', function () {
    $own = License::factory()->create(['customer_id' => $this->customer->id]);
    $foreign = License::factory()->create();

    $response = $this->get(portalTabs()['licenses'])->assertOk();

    $response->assertSee('<details', false)
        ->assertSee($own->key)
        ->assertDontSee($foreign->key)
        ->assertDontSee($foreign->key_hint);

    expect(substr_count($response->getContent(), $own->key))->toBe(1);
});

it('does not expose the key of a revoked license', function () {
    $revoked = License::factory()->revoked()->create(['customer_id' => $this->customer->id]);

    $this->get(portalTabs()['licenses'])->assertOk()->assertDontSee($revoked->key);
});

it('shows an empty state when the customer has no license', function () {
    License::query()->where('customer_id', $this->customer->id)->forceDelete();

    $this->get(portalTabs()['licenses'])->assertOk()->assertSee(__('site_customer_area.licenses.empty_title'));
});

it('lists invoices with a download link for the customer\'s own invoice', function () {
    $this->get(portalTabs()['invoices'])
        ->assertOk()
        ->assertSee($this->invoice->number)
        ->assertSee('/faturalar/'.$this->invoice->public_id.'/pdf', false);
});

it('renders the HTML invoice document with the compact new look when the PDF engine fails', function () {
    Storage::fake('billing');
    Pdf::shouldReceive('html')->andReturnSelf();
    Pdf::shouldReceive('format')->andReturnSelf();
    Pdf::shouldReceive('generatePdfContent')->andThrow(new RuntimeException('motor yok'));

    $response = $this->get(Accounts::area('invoice', params: ['invoice' => $this->invoice->public_id]))->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/html');
    $response->assertSee($this->invoice->number)->assertSee('font-family: "Geist"', false)->assertDontSee('onclick', false);
    Storage::disk('billing')->assertMissing('invoices/'.$this->invoice->public_id.'.pdf');
});

it('serves the invoice as a stored PDF with its checksum when the PDF engine works', function () {
    Storage::fake('billing');
    Pdf::fake();

    $response = $this->get(Accounts::area('invoice', params: ['invoice' => $this->invoice->public_id]))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($response->getContent())->toBe(DummyPdf::content());

    $invoice = $this->invoice->fresh();
    Storage::disk('billing')->assertExists('invoices/'.$this->invoice->public_id.'.pdf');
    expect($invoice->pdf_path)->toBe('invoices/'.$this->invoice->public_id.'.pdf')->and($invoice->pdf_sha256)->toBe(hash('sha256', DummyPdf::content()));
});

it('pre-renders pending invoice PDFs from the console so the request only reads the stored file', function () {
    Storage::fake('billing');
    Pdf::fake();
    $this->invoice->forceFill(['issued_at' => now()->subHour()])->saveQuietly();

    $this->artisan('billing:render-invoice-pdfs')->assertSuccessful();

    expect($this->invoice->fresh()->pdf_path)->toBe('invoices/'.$this->invoice->public_id.'.pdf');
    Storage::disk('billing')->assertExists('invoices/'.$this->invoice->public_id.'.pdf');
});

it('shows the history timeline with the purchase', function () {
    $this->get(portalTabs()['history'])->assertOk()->assertSee('ui-timeline', false);
});

it('shows the subscription with plan and cancel confirmation fallback', function () {
    $this->get(portalTabs()['subscription'])
        ->assertOk()
        ->assertSee($this->scenario->plan->name)
        ->assertSee(__('site_customer_area.subscription.cancel'))
        ->assertSee('<details', false);
});

it('shows the profile form with the current billing data and sends an info mail on tax id change', function () {
    Mail::fake();

    $this->get(portalTabs()['profile'])->assertOk()->assertSee('name="billing_name"', false);

    $profile = BillingProfile::query()->where('customer_id', $this->customer->id)->firstOrFail();

    $this->post(Accounts::area('profile'), [
        'billing_name' => $profile->billing_name, 'tax_id' => '1234567890', 'country_code' => 'TR', 'address' => 'Adres 1',
        'invoice_email' => 'yeni@example.test', 'city' => 'Ankara', 'postal_code' => '06000', 'tax_office' => 'Çankaya',
    ])->assertRedirect();

    Mail::assertQueued(PortalProfileChangedMail::class);
});

it('keeps another customer\'s data out of every tab', function () {
    // Yabancı müşteriye gerçek bir satın alım (fatura, abonelik, lisans, geçmiş) verilir; hiçbiri sekmelerde görünmez.
    $other = BillingFixtures::customer('TR', '3333333333', 'Gizli Yabancı Ltd.');
    $this->scenario->customer = $other;
    $foreign = $this->scenario->purchase();
    $this->scenario->customer = $this->customer;
    $foreignInvoice = Invoice::query()->findOrFail($foreign['payment']->invoice_id);

    foreach (portalTabs() as $url) {
        $this->get($url)->assertOk()
            ->assertDontSee('Gizli Yabancı Ltd.')
            ->assertDontSee($foreignInvoice->number)
            ->assertDontSee($foreignInvoice->public_id)
            ->assertDontSee($foreign['subscription']->public_id)
            ->assertDontSee($foreign['license']->key);
    }
});

it('renders every tab in all five languages with the customer locale', function (string $locale) {
    $this->customer->forceFill(['locale' => $locale])->save();
    Accounts::actingAsCustomer($this->customer)->forceFill(['locale' => $locale])->save();

    foreach (portalTabs($locale) as $tab => $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee(trans('site_customer_area.nav.'.$tab, [], $locale));
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('signs out from every tab and offers a language choice on the profile', function () {
    foreach (portalTabs() as $url) {
        $this->get($url)->assertOk()->assertSee('action="'.url('/').'/cikis/"', false);
    }

    $this->get(Accounts::area('profile'))->assertSee('name="language"', false);
});

it('gives every account tab a breadcrumb starting at the customer area', function () {
    foreach (portalTabs() as $url) {
        $this->get($url)->assertOk()->assertSee('ui-breadcrumb', false);
    }
});

it('links rejected profile fields from the summary', function () {
    $this->followingRedirects()->from(Accounts::area('profile'))
        ->post(Accounts::area('profile'), ['billing_name' => '', 'invoice_email' => 'x'])
        ->assertOk()
        ->assertSee('href="#billing_name"', false)
        ->assertSee('href="#invoice_email"', false);
});
