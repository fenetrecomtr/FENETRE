<?php

use App\Models\Billing\Invoice;
use App\Models\Billing\Subscription;
use App\Models\CustomerAccount;
use App\Models\User;
use App\Support\Panel\PanelPath;
use Tests\Support\Accounts;

beforeEach(function (): void {
    $this->withHeader('Accept-Language', 'tr');
});

it('sends guests to the sign-in screen', function (string $path): void {
    $this->get($path)->assertRedirect(Accounts::url('login', 'tr'));
})->with(['/hesabim/', '/hesabim/lisanslar/', '/hesabim/abonelik/', '/hesabim/faturalar/', '/hesabim/gecmis/', '/hesabim/profil/']);

it('does not let a panel session into the customer area', function (): void {
    $this->actingAs(User::factory()->owner()->create())->get('/hesabim/')->assertRedirect(Accounts::url('login', 'tr'));
});

it('gives a customer no way into the panel', function (): void {
    $account = CustomerAccount::factory()->create();

    Accounts::actingAs($this, $account)->get(PanelPath::url())->assertRedirect(PanelPath::loginUrl());
});

it('shows the signed-in customer privately, with a logout form', function (): void {
    $account = CustomerAccount::factory()->forCustomer(Accounts::customer())->create();

    $response = Accounts::actingAs($this, $account)->get('/hesabim/')->assertOk()
        ->assertSee('action="'.url('/').Accounts::path('logout', $account->locale).'"', false);

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
});

it('never shows another customer\'s invoice or accepts another customer\'s subscription', function (): void {
    $account = CustomerAccount::factory()->forCustomer(Accounts::customer())->create();
    $foreign = Invoice::factory()->create();

    Accounts::actingAs($this, $account)->get(Accounts::area('invoice', params: ['invoice' => $foreign->public_id]))->assertNotFound();
    Accounts::actingAs($this, $account)->post(Accounts::area('cancel'), ['subscription' => Subscription::factory()->create()->public_id])->assertNotFound();
});

it('closes the area when the customer record is deleted', function (): void {
    $customer = Accounts::customer();
    $account = CustomerAccount::factory()->forCustomer($customer)->create();
    $customer->delete();

    Accounts::actingAs($this, $account)->get('/hesabim/')->assertRedirect(Accounts::url('login', $account->locale));
});
