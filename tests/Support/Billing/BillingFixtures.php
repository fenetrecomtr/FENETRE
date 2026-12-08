<?php

namespace Tests\Support\Billing;

use App\Models\Billing\TaxRate;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Plan;

/** Faturalama testlerinin ortak katalog, vergi ve müşteri fikstürleri. */
final class BillingFixtures
{
    /**
     * Fiyat satırlı plan.
     *
     * @param  array<string, array<string, string>>  $prices  para birimi => [dönem => tutar]
     */
    public static function plan(string $code = 'pro', array $prices = ['TRY' => ['monthly' => '1000.00', 'yearly' => '10000.00'], 'EUR' => ['monthly' => '30.00']], bool $active = true): Plan
    {
        $plan = Plan::query()->create([
            'code' => $code,
            'name' => ['tr' => 'Profesyonel', 'en' => 'Professional'],
            'is_active' => $active,
        ]);

        foreach ($prices as $currency => $periods) {
            foreach ($periods as $period => $amount) {
                $plan->prices()->create(['currency' => $currency, 'billing_period' => $period, 'amount' => $amount]);
            }
        }

        return $plan;
    }

    /**
     * Fiyat satırlı modül.
     *
     * @param  array<string, array<string, string>>  $prices
     */
    public static function module(string $key = 'crm', array $prices = ['TRY' => ['monthly' => '200.00']]): Module
    {
        $module = Module::query()->create(['key' => $key, 'name' => ['tr' => 'CRM Modülü', 'en' => 'CRM Module'], 'is_active' => true]);

        foreach ($prices as $currency => $periods) {
            foreach ($periods as $period => $amount) {
                $module->prices()->create(['currency' => $currency, 'billing_period' => $period, 'amount' => $amount]);
            }
        }

        return $module;
    }

    /** Yürürlükteki varsayılan oran (yüzde). */
    public static function taxRate(string $country = 'TR', string $rate = '20.0000', string $validFrom = '2023-07-10', ?string $validTo = null): TaxRate
    {
        return TaxRate::factory()->country($country, $rate)->create(['valid_from' => $validFrom, 'valid_to' => $validTo]);
    }

    public static function customer(string $country = 'TR', ?string $taxNumber = null, string $name = 'Örnek Müşteri A.Ş.'): Customer
    {
        return Customer::query()->create([
            'type' => 'organization',
            'name' => $name,
            'email' => fake()->unique()->safeEmail(),
            'country_code' => $country,
            'tax_number' => $taxNumber,
            'locale' => 'tr',
        ]);
    }
}
