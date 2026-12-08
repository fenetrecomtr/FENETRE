<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Genel site için gerekli ilk veriyi tek giriş noktasından tohumlar: sistem sayfaları, menü konumları ve
 * varsayılan yayımlı içerik. Her adım yeniden çalıştırmaya güvenlidir. Yeni kurulum/ilk dağıtım bunu çağırır
 * (`db:seed --class=CmsSiteSeeder`); örnek katalog gibi yerel geliştirme verisi içermez.
 */
class CmsSiteSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CmsSystemPagesSeeder::class,
            CmsMenuSeeder::class,
            CmsDefaultContentSeeder::class,
            CmsContentSeeder::class,
        ]);
    }
}
