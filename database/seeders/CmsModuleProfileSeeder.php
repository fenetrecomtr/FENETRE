<?php

namespace Database\Seeders;

use App\Enums\Cms\CatalogSubject;
use App\Models\Cms\CatalogProfile;
use App\Models\Module;
use App\Site\Publishing\PublishingService;
use App\Support\Cms\SeedModuleContent;
use App\Support\Cms\SeedSeo;
use App\Support\Lang\Locales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Katalogdaki etkin modüller için pazarlama profili (sayfa) oluşturur ve 5 dilde yayımlar. Profili zaten olan modüle
 * dokunulmaz; içeriği hazır olmayan modül atlanır. Fiyat ve kapsam katalogdan okunur, profil yalnız anlatım taşır.
 */
class CmsModuleProfileSeeder extends Seeder
{
    public function run(SeedModuleContent $content, PublishingService $publishing, SeedSeo $seo): void
    {
        $locales = Locales::codes();

        foreach (Module::query()->where('is_active', true)->orderBy('sort_order')->get() as $module) {
            $contentKey = $content->contentKey($module->key);

            if ($contentKey === null || $this->hasProfile($module)) {
                continue;
            }

            // Profil ve çevirileri tek işlemdir: yarıda kalırsa profil kalmaz, yeniden çalıştırma baştan yazar.
            DB::transaction(function () use ($module, $content, $contentKey, $locales, $seo, $publishing): void {
                $profile = CatalogProfile::query()->create(['profilable_type' => CatalogSubject::Module, 'profilable_id' => $module->getKey()]);

                foreach ($locales as $locale) {
                    $data = $content->for($contentKey, $locale);

                    $profile->translations()->create([
                        'locale' => $locale,
                        'slug' => $data['slug'],
                        'headline' => $data['headline'],
                        'tagline' => $data['tagline'],
                        'summary' => $data['summary'],
                        'blocks' => $data['blocks'],
                        'features' => $data['features'],
                    ]);

                    $seo->write($profile, $locale, $data['seo_title'], $data['summary'], 'Product');

                    $publishing->publish($profile, $locale);
                }
            });
        }
    }

    private function hasProfile(Module $module): bool
    {
        return CatalogProfile::query()
            ->where('profilable_type', CatalogSubject::Module->value)
            ->where('profilable_id', $module->getKey())
            ->exists();
    }
}
