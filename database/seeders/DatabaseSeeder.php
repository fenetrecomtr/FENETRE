<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SystemDataSeeder::class);
        $this->call(AdminUserSeeder::class);

        // Genel site: sistem sayfaları, menüler ve varsayılan yayımlı içerik (yeniden çalıştırmaya güvenli).
        $this->call(CmsSiteSeeder::class);

        // Örnek katalog verisi yalnız yerel/test ortamındadır; canlıya tohumlanmaz.
        if (! app()->isProduction()) {
            $this->call(CatalogSampleSeeder::class);
        }
    }
}
