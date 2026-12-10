<?php

use App\Enums\Billing\OrderType;
use App\Models\Billing\BillingProfile;
use App\Models\Billing\Invoice;
use App\Models\Billing\Order;
use App\Services\Accounts\Mail\PasswordLinkMail;
use App\Services\Billing\Gateways\FakeGateway;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;

require_once __DIR__.'/PlanChangeHelpers.php';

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

/** Başka bir müşterinin satın alımını (fatura + abonelik) oluşturur. */
function otherCustomerPurchase(): array
{
    $other = BillingFixtures::customer('TR', '2222222222', 'Diğer Müşteri A.Ş.');
    $scenario = test()->scenario;
    $scenario->customer = $other;
    $result = $scenario->purchase();
    $scenario->customer = test()->customer;

    return [$other, Invoice::query()->findOrFail($result['payment']->invoice_id), $result['subscription']];
}

it('refuses portal pages to a visitor without a customer session', function () {
    app('auth')->guard('customer')->forgetUser();

    $this->get(Accounts::area('home'))->assertRedirect();
    $this->get(Accounts::area('invoices'))->assertRedirect();
});

it('answers the invoices page', function () {
    $this->get(Accounts::area('invoices'))->assertOk();
});

it('denies another customer\'s invoice document and subscription actions with 404', function () {
    [, $foreignInvoice, $foreignSubscription] = otherCustomerPurchase();

    $this->get(Accounts::area('invoice', params: ['invoice' => $foreignInvoice->public_id]))->assertNotFound();
    $this->post(Accounts::area('cancel'), ['subscription' => $foreignSubscription->public_id])->assertNotFound();
    $this->post(Accounts::area('payment-method'), ['subscription' => $foreignSubscription->public_id])->assertNotFound();

    expect($foreignSubscription->refresh()->cancel_at_period_end)->toBeFalse();
});

it('downloads the customer\'s own invoice document', function () {
    // PDF motoru ve billing diski sahtelenir: sonuç belirlenimcidir ve gerçek depoya yazılmaz.
    Storage::fake('billing');
    Pdf::shouldReceive('html')->andReturnSelf();
    Pdf::shouldReceive('format')->andReturnSelf();
    Pdf::shouldReceive('generatePdfContent')->andThrow(new RuntimeException('motor yok'));

    $response = $this->get(Accounts::area('invoice', params: ['invoice' => $this->invoice->public_id]))->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/html')
        ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex');
    $response->assertSee($this->invoice->number)->assertSee('1.200,00', false);
});

it('cancels at period end and lets the customer undo it', function () {
    $this->post(Accounts::area('cancel'), ['subscription' => $this->subscription->public_id, 'note' => 'Fiyat'])->assertRedirect();
    expect($this->subscription->refresh()->cancel_at_period_end)->toBeTrue();

    $this->post(Accounts::area('resume'), ['subscription' => $this->subscription->public_id])->assertRedirect();
    expect($this->subscription->refresh()->cancel_at_period_end)->toBeFalse();
});

it('opens a payment for a plan upgrade and schedules a downgrade without payment', function () {
    $business = BillingFixtures::plan('business', ['TRY' => ['monthly' => '2000.00']]);
    $starter = BillingFixtures::plan('starter', ['TRY' => ['monthly' => '500.00']]);
    $business->forceFill(['is_purchasable' => true])->save();
    $starter->forceFill(['is_purchasable' => true])->save();

    confirmPlanChange(Accounts::area('plan'), $this->subscription->public_id, 'business')
        ->assertStatus(303)->assertRedirectContains('https://gateway.invalid/pay/');
    expect(Order::query()->where('type', OrderType::PlanChange->value)->count())->toBe(1);

    confirmPlanChange(Accounts::area('plan'), $this->subscription->public_id, 'starter')
        ->assertRedirect()->assertSessionHas('notice');
    expect(Order::query()->where('type', OrderType::PlanChange->value)->count())->toBe(1);
});

it('opens the provider-hosted page to update the payment method', function () {
    $this->post(Accounts::area('payment-method'), ['subscription' => $this->subscription->public_id])
        ->assertStatus(303)->assertRedirect('https://gateway.invalid/setup');
});

it('updates the billing profile for future documents only', function () {
    $response = $this->post(Accounts::area('profile'), [
        'billing_name' => 'Yeni Unvan Ltd.', 'tax_id' => '1234567890', 'country_code' => 'TR', 'address' => 'Yeni Adres 5',
        'invoice_email' => 'yeni@example.test', 'city' => 'Ankara', 'postal_code' => '06000', 'tax_office' => 'Çankaya',
    ]);

    $response->assertRedirect()->assertSessionHas('notice');
    expect(BillingProfile::query()->where('customer_id', $this->customer->id)->value('billing_name'))->toBe('Yeni Unvan Ltd.')
        ->and($this->invoice->refresh()->bill_name)->toBe($this->customer->name);
});

it('rejects a profile with an invalid tax number', function () {
    $this->post(Accounts::area('profile'), [
        'billing_name' => 'Yeni Unvan', 'tax_id' => '1234567891', 'country_code' => 'TR', 'address' => 'Adres', 'invoice_email' => 'a@example.test',
    ])->assertSessionHasErrors('tax_id');
});

it('builds mailed links from the configured address, not from the Host header of the request', function () {
    Mail::fake();
    config(['app.url' => 'https://panel.example.test']);
    app('auth')->guard('customer')->forgetUser();

    $this->post('http://other.example.test'.Accounts::path('forgot'), ['email' => $this->customer->email])->assertRedirect();

    Mail::assertQueued(PasswordLinkMail::class, fn (PasswordLinkMail $mail) => str_starts_with($mail->url, 'https://panel.example.test/'));
});
