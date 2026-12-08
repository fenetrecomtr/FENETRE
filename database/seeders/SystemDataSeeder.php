<?php

namespace Database\Seeders;

use Database\Seeders\Comms\CommsSeeder;
use Illuminate\Database\Seeder;

/**
 * Her kurulumda (yerel, test, canlı) bulunması gereken sistem verisi: sistem sayfaları, menü, vergi oranları,
 * destek varsayılanları, bildirim şablonları ve kuralları. Örnek veri ve yönetici hesabı burada DEĞİLDİR.
 *
 * Her tohumlayıcı tekrar çalıştırılabilirdir (idempotent): mevcut kayıtlar ezilmez, eksikler tamamlanır.
 * Canlıda `deploy.sh --first` bu sınıfı çağırır; geliştirmede `DatabaseSeeder` zincirinin parçasıdır.
 */
class SystemDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CmsSystemPagesSeeder::class,
            CmsMenuSeeder::class,
            BillingSeeder::class,
            SupportDefaultsSeeder::class,
            CommsSeeder::class,
        ]);
    }
}
