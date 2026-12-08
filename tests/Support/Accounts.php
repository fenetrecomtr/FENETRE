<?php

namespace Tests\Support;

use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Services\Accounts\AccountUrls;
use App\Services\Accounts\CustomerAreaUrls;
use Database\Factories\CustomerAccountFactory;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Hesap ekranı testlerinin ortak adımları. */
final class Accounts
{
    public const PASSWORD = CustomerAccountFactory::PASSWORD;

    /** Ekranın dildeki yolu (`/giris/`, `/en/login/`). */
    public static function path(string $page, string $locale = 'tr'): string
    {
        return app(AccountUrls::class)->path($page, $locale);
    }

    /** Ekranın mutlak adresi (sonda `/`). */
    public static function url(string $page, string $locale = 'tr'): string
    {
        return app(AccountUrls::class)->url($page, $locale);
    }

    /**
     * Müşteri alanı sayfasının mutlak adresi (`/hesabim/faturalar/`); `$params` yol parametreleri (`invoice`), `$query` sorgu dizesidir.
     *
     * @param  array<string, string>  $params
     * @param  array<string, scalar>  $query
     */
    public static function area(string $page, string $locale = 'tr', array $params = [], array $query = []): string
    {
        return app(CustomerAreaUrls::class)->url($page, $locale, $params, $query);
    }

    /** @param  array<string, mixed>  $attributes */
    public static function customer(array $attributes = []): Customer
    {
        return Customer::query()->create(['type' => 'individual', 'name' => 'Örnek Müşteri', 'email' => fake()->unique()->safeEmail(), 'locale' => 'tr', ...$attributes]);
    }

    public static function signIn(TestCase $test, string $email, string $password = self::PASSWORD, array $extra = []): TestResponse
    {
        return $test->from(self::path('login'))->post(self::path('login'), ['email' => $email, 'password' => $password, ...$extra]);
    }

    /** Oturum açmış müşteri (koruyucu `customer`; varsayılan koruyucu değişmez). */
    public static function actingAs(TestCase $test, CustomerAccount $account): TestCase
    {
        app('auth')->guard('customer')->setUser($account);

        return $test;
    }

    /** Müşteri kaydına bağlı, doğrulanmış bir hesabı oturuma alır ve döndürür. */
    public static function actingAsCustomer(Customer $customer): CustomerAccount
    {
        $account = CustomerAccount::query()->where('customer_id', $customer->getKey())->first()
            ?? CustomerAccount::factory()->forCustomer($customer)->create();
        app('auth')->guard('customer')->setUser($account);

        return $account;
    }
}
