<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Faturalama başlangıç verisi: vergi oranları. */
class BillingSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(BillingTaxRateSeeder::class);
    }
}
