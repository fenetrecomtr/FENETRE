<?php

namespace Database\Seeders;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Support\Cms\SeedSeo;
use App\Support\Lang\Locales;
use Illuminate\Database\Seeder;

/**
 * Sistem sayfalarına (fiyatlar, karşılaştırma, modüller, blog dizini, iletişim, SSS ve yasal sayfalar) dil başına
 * arama sonucu başlığı ve açıklaması yazar; böylece her genel sayfada meta ve sosyal paylaşım açıklaması bulunur.
 *
 * Metinler `lang/{dil}/cms_seed_system.php` dosyalarındadır. Var olan SEO satırına dokunulmaz (editörün yazdığı
 * korunur), bu yüzden yeniden çalıştırmak güvenlidir.
 */
class CmsSystemPagesSeoSeeder extends Seeder
{
    /** Şema.org türü gerektiren sayfalar dışında hepsi sıradan web sayfasıdır. */
    private const SCHEMA_TYPES = [
        'contact' => 'ContactPage',
        'faq' => 'FAQPage',
        'blog_index' => 'CollectionPage',
        'pricing' => 'WebPage',
    ];

    public function run(SeedSeo $seo): void
    {
        $locales = Locales::codes();

        foreach (array_keys(trans('cms_seed_system.pages', [], 'en')) as $key) {
            $page = Page::query()->where('key', $key)->first();

            if ($page === null || PageKind::tryFrom($key) === null) {
                continue;
            }

            foreach ($locales as $locale) {
                $seo->write(
                    $page,
                    $locale,
                    (string) trans('cms_seed_system.pages.'.$key.'.title', [], $locale),
                    (string) trans('cms_seed_system.pages.'.$key.'.description', [], $locale),
                    self::SCHEMA_TYPES[$key] ?? 'WebPage',
                );
            }
        }
    }
}
