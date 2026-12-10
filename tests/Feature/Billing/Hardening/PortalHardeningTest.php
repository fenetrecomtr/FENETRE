<?php

use App\Models\Billing\BillingProfile;
use App\Models\Billing\Order;
use App\Services\Billing\Gateways\FakeGateway;
use App\Services\Billing\Portal\PortalProfileChangedMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;

require_once __DIR__.'/../Portal/PlanChangeHelpers.php';

beforeEach(function () {
    FakeGateway::reset();
    PurchaseScenario::captureNotifications();
    $this->scenario = new PurchaseScenario;
    $this->scenario->plan->forceFill(['is_purchasable' => true])->save();
    ['subscription' => $this->subscription] = $this->scenario->purchase();
    $this->customer = $this->scenario->customer->refresh();
    Accounts::actingAsCustomer($this->customer);
});

$profile = fn (array $overrides = []): array => $overrides + [
    'billing_name' => 'Yeni Unvan Ltd.', 'tax_id' => '1234567890', 'country_code' => 'TR', 'address' => 'Yeni Adres 5',
    'invoice_email' => 'yeni@example.test', 'city' => 'Ankara', 'postal_code' => '06000', 'tax_office' => 'Çankaya',
];

it('warns the previous invoice email and the account email when the invoice email changes', function () use ($profile) {
    Mail::fake();
    BillingProfile::query()->where('customer_id', $this->customer->id)->update(['invoice_email' => 'eski@example.test']);

    $this->post(Accounts::area('profile'), $profile())->assertRedirect();

    Mail::assertQueued(PortalProfileChangedMail::class, fn (PortalProfileChangedMail $mail) => $mail->hasTo('eski@example.test'));
    Mail::assertQueued(PortalProfileChangedMail::class, fn (PortalProfileChangedMail $mail) => $mail->hasTo($this->customer->email));
    // Hiçbir uyarı yeni adrese gitmez ve hiçbirinin gövdesi yeni adresi içermez.
    Mail::assertQueuedCount(2);
    Mail::assertNotQueued(PortalProfileChangedMail::class, fn (PortalProfileChangedMail $mail) => $mail->hasTo('yeni@example.test') || str_contains((string) $mail->render(), 'yeni@example.test'));
});

it('stays quiet for edits that touch neither the invoice email nor the tax number', function () use ($profile) {
    Mail::fake();
    $current = BillingProfile::query()->where('customer_id', $this->customer->id)->firstOrFail();

    $this->post(Accounts::area('profile'), $profile(['invoice_email' => $current->invoice_email, 'tax_id' => $current->tax_id, 'address' => 'Başka Adres']))->assertRedirect();
    Mail::assertNotQueued(PortalProfileChangedMail::class);
});

it('warns when the tax number changes', function () use ($profile) {
    Mail::fake();
    $current = BillingProfile::query()->where('customer_id', $this->customer->id)->firstOrFail();

    $this->post(Accounts::area('profile'), $profile(['invoice_email' => $current->invoice_email, 'tax_id' => '']))->assertRedirect();

    Mail::assertQueued(PortalProfileChangedMail::class);
});

it('limits plan changes per customer', function () {
    config(['billing.portal.plan_changes_per_hour' => 2]);
    RateLimiter::clear('billing-plan-change:'.$this->customer->id);
    $business = BillingFixtures::plan('business', ['TRY' => ['monthly' => '2000.00']]);
    $business->forceFill(['is_purchasable' => true])->save();
    $url = Accounts::area('plan');
    $change = fn () => confirmPlanChange($url, $this->subscription->public_id, 'business');

    $change()->assertStatus(303);
    $change()->assertStatus(303);
    expect(Order::query()->where('type', 'plan_change')->count())->toBe(2);

    $blocked = $change();

    $blocked->assertRedirect()->assertSessionHasErrors('form');
    expect(Order::query()->where('type', 'plan_change')->count())->toBe(2);
});
