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

        // Örnek katalog verisi yalnız yerel ortamdadır; tohumlayıcı ortam koşulunu kendisi denetler, canlıya tohumlanmaz.
        $this->call(CatalogSampleSeeder::class);
    }
}
