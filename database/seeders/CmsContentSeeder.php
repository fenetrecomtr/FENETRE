<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Genel sitenin gerçek içeriğini 5 dilde tohumlar: sık sorulan sorular, ekran görüntüsü yer tutucuları, ana sayfa,
 * ERP/CRM ürün sayfaları, hakkımızda, sistem sayfalarının arama açıklamaları, modül profilleri ve blog. Sıra önemlidir: sayfa blokları SSS grubuna ve ekran
 * görüntülerine, blog yazıları kategori/etiket kayıtlarına başvurur.
 *
 * Her adım yeniden çalıştırmaya güvenlidir ve editörün yazdığı ya da değiştirdiği içeriğe dokunmaz. Metinler
 * `lang/{dil}/cms_seed*.php` dosyalarında, yapı `App\Support\Cms\Seed*` sınıflarındadır. `CmsSystemPagesSeeder` ve
 * `CmsDefaultContentSeeder` önce çalışmış olmalıdır.
 */
class CmsContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CmsFaqSeeder::class,
            CmsScreenshotSeeder::class,
            CmsPageContentSeeder::class,
            CmsSystemPagesSeoSeeder::class,
            CmsModuleProfileSeeder::class,
            CmsBlogSeeder::class,
        ]);
    }
}
