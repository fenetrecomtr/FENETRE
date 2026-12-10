<?php

namespace Database\Seeders;

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Page;
use App\Support\Lang\Locales;
use Illuminate\Database\Seeder;

/**
 * Sistem sayfalarını (ana sayfa, fiyatlandırma, blog dizini, yasal sayfalar...) her dilde taslak olarak oluşturur.
 * Başlık ve ilk adres `lang/*` dosyalarından gelir; kodda sabit slug/başlık yoktur. Yeniden çalıştırmak
 * mevcut sayfalara ve düzenlenmiş içeriğe dokunmaz (eksik olanı tamamlar).
 */
class CmsSystemPagesSeeder extends Seeder
{
    public function run(): void
    {
        $locales = Locales::codes();

        foreach (PageKind::system() as $order => $kind) {
            $page = Page::query()->firstOrCreate(
                ['key' => $kind->value],
                ['kind' => $kind, 'sort_order' => $order, 'noindex_default' => $kind->isUtility()],
            );

            foreach ($locales as $locale) {
                $page->translations()->firstOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => trans('cms.page_kinds.'.$kind->value, [], $locale),
                        'slug' => trans('site.system_slugs.'.$kind->value, [], $locale),
                        'blocks' => [],
                        'status' => PublishStatus::Draft,
                    ],
                );
            }
        }
    }
}
