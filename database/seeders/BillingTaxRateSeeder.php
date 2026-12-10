<?php

namespace Database\Seeders;

use App\Models\Billing\TaxRate;
use Illuminate\Database\Seeder;

/**
 * Yurt içi varsayılan KDV oranı. Tekrar çalıştırılabilir: kod ile eşleşen kayıt varsa dokunulmaz. Geçerlilik başlangıcı ve oran, canlıya
 * çıkmadan önce mali müşavirle doğrulanmalıdır; geçmiş belgeler oranı kopyaladığından sonradan değişiklik onları etkilemez.
 */
class BillingTaxRateSeeder extends Seeder
{
    public function run(): void
    {
        $rate = TaxRate::query()->firstOrNew(['code' => 'tr_kdv_standard']);

        // Panelden düzenlenmiş kayıt ezilmez: yalnız eksik olan oluşturulur.
        if ($rate->exists) {
            return;
        }

        $rate->forceFill([
            'country_code' => 'TR',
            'rate' => '20.0000',
            'valid_from' => '2023-07-10',
            'valid_to' => null,
            'is_default' => true,
        ]);

        $rate->setTranslations('name', [
            'tr' => 'KDV (Genel Oran)',
            'en' => 'VAT (Standard Rate)',
            'de' => 'Mehrwertsteuer (Regelsatz)',
            'fr' => 'TVA (taux normal)',
            'nl' => 'Btw (standaardtarief)',
        ]);

        $rate->save();
    }
}
