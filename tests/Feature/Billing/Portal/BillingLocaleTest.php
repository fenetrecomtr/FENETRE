<?php

use Tests\Support\Accounts;
use Tests\Support\Billing\BillingFixtures;
use Tests\Support\Billing\CheckoutHelpers;

/*
| Ödeme formu ve fatura bilgisi formunda sunucu doğrulama iletileri ile hız sınırı sayfası
| ziyaretçinin dilinde çıkar (dil, Form Request ve hız sınırından önce uygulanır).
*/

/** Beklenen doğrulama iletisi: kural metni ve alan adı verilen dilde. */
function requiredMessage(string $fieldKey, string $locale): string
{
    return __('validation.required', ['attribute' => __($fieldKey, [], $locale)], $locale);
}

dataset('foreign locales', ['de', 'fr']);

it('translates checkout validation errors and field names', function (string $locale) {
    $this->from(route('billing.checkout'))
        ->post(route('billing.checkout.store'), CheckoutHelpers::payload('pro', ['lang' => $locale, 'address' => '']))
        ->assertSessionHasErrors(['address' => requiredMessage('billing_checkout.fields.address', $locale)]);
})->with('foreign locales');

it('translates profile validation errors in the language of the customer', function (string $locale) {
    $customer = tap(BillingFixtures::customer())->update(['locale' => $locale]);

    Accounts::actingAsCustomer($customer);

    $this->post(Accounts::area('profile', $locale), ['address' => ''])
        ->assertSessionHasErrors(['address' => requiredMessage('site_customer_area.fields.address', $locale)]);
})->with('foreign locales');

it('shows the rate limit page in the language of the request', function (string $locale) {
    foreach (range(1, 60) as $attempt) {
        $this->post(route('billing.checkout.store'), ['lang' => $locale]);
    }

    app()->setLocale('tr');

    $this->post(route('billing.checkout.store'), ['lang' => $locale])
        ->assertStatus(429)
        ->assertSee('lang="'.$locale.'"', false)
        ->assertSee(__('ops_errors.429.title', [], $locale));
})->with('foreign locales');

it('rate limits the checkout preview page like the other checkout endpoints', function () {
    foreach (range(1, 60) as $attempt) {
        $this->get(route('billing.checkout'));
    }

    $this->get(route('billing.checkout'))->assertStatus(429);
});
