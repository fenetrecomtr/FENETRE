<?php

namespace Database\Seeders;

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Revision;
use App\Site\Publishing\PublishingService;
use App\Support\Cms\SeedPageBlocks;
use App\Support\Cms\SeedSeo;
use App\Support\Cms\SeedText;
use Illuminate\Database\Seeder;

/**
 * Ana sayfayı zengin bloklarla yeniler; ERP, CRM ve hakkımızda sayfalarını doldurup yayımlar. Yalnızca düzenlenmemiş
 * çeviriye yazar: editörün yazdığı, yayından aldığı ya da sürüm geçmişi biriken çeviriye dokunulmaz. Ana sayfa için tek
 * istisna, `CmsDefaultContentSeeder`'ın yazdığı ilk (kısa) varsayılan içeriktir; o hâlâ duruyorsa değiştirilir.
 */
class CmsPageContentSeeder extends Seeder
{
    /** @var list<PageKind> */
    private const PAGES = [PageKind::Home, PageKind::ProductErp, PageKind::ProductCrm, PageKind::About];

    public function run(PublishingService $publishing, SeedPageBlocks $blocks, SeedSeo $seo, SeedText $text): void
    {
        foreach (self::PAGES as $kind) {
            $page = Page::query()->where('key', $kind->value)->first();

            if ($page === null) {
                continue;
            }

            foreach ($page->translations as $translation) {
                if (! $this->isReplaceable($page, $translation, $kind)) {
                    continue;
                }

                $locale = $translation->locale;
                $translation->blocks = $blocks->for($kind, $locale);
                $translation->summary = $blocks->summary($kind, $locale);
                $translation->save();

                $seo->write($page, $locale, $blocks->seoTitle($kind, $locale), $blocks->summary($kind, $locale), $blocks->schemaType($kind));

                $publishing->publish($page, $locale);
            }
        }
    }

    /** Çeviri tohumdan beri editör eli değmemiş mi (ya da yalnızca ilk varsayılan ana sayfa içeriği mi)? */
    private function isReplaceable(Page $page, PageTranslation $translation, PageKind $kind): bool
    {
        if ($kind === PageKind::Home && $this->isDefaultHome($translation)) {
            return true;
        }

        return $translation->status === PublishStatus::Draft
            && blank($translation->blocks)
            && ! Revision::query()
                ->where('revisionable_type', $page->getMorphClass())
                ->where('revisionable_id', $page->getKey())
                ->where('locale', $translation->locale)
                ->exists();
    }

    /** Ana sayfa hâlâ yalnızca varsayılan iki bloğu (giriş + çağrı) mı taşıyor? */
    private function isDefaultHome(PageTranslation $translation): bool
    {
        $blocks = $translation->blocks ?? [];

        return count($blocks) === 2
            && ($blocks[0]['type'] ?? null) === 'hero'
            && ($blocks[1]['type'] ?? null) === 'cta_banner'
            && ($blocks[0]['data']['title'] ?? null) === trans('site_defaults.home.title', [], $translation->locale);
    }
}
