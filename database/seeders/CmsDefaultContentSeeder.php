<?php

namespace Database\Seeders;

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Revision;
use App\Site\Publishing\PublishingService;
use App\Site\Routing\SiteUrlPolicy;
use Illuminate\Database\Seeder;

/**
 * Yeni kurulumda genel sitenin boş kalmaması için sistem sayfalarına varsayılan içerik yazar ve yayımlar:
 * ana sayfa, fiyatlandırma, karşılaştırma, iletişim ve yasal sayfalar ile veriyi kendi işleyicisi üreten dizin sayfaları.
 * Metinler `lang/*\/site_defaults.php` dosyalarından gelir (5 dil); marka adı kodda yazılı değildir.
 *
 * Yalnızca HİÇ düzenlenmemiş (taslak, boş blok, sürüm geçmişi yok) çeviriler doldurulur; editörün yazdığı, yayından
 * aldığı ya da sildiği içeriğe yeniden çalıştırmada dokunulmaz. `CmsSystemPagesSeeder` önce çalışmış olmalıdır.
 */
class CmsDefaultContentSeeder extends Seeder
{
    /** Bloğu olmayan, sayfa içeriğini işleyicisi üreten dizin/yardımcı sayfalar (yalnız yayımlanır). */
    private const HANDLER_RENDERED = [PageKind::ModulesIndex, PageKind::BlogIndex, PageKind::Faq, PageKind::Search, PageKind::NotFound];

    /** Yasal sayfalar: gövde `site_defaults.legal.{tür}`. */
    private const LEGAL = [PageKind::Privacy, PageKind::Terms, PageKind::Cookies, PageKind::Kvkk];

    public function run(PublishingService $publishing): void
    {
        $kinds = [PageKind::Home, PageKind::Pricing, PageKind::Compare, PageKind::Contact, ...self::LEGAL, ...self::HANDLER_RENDERED];

        foreach (Page::query()->with('translations')->whereIn('kind', array_map(fn (PageKind $kind): string => $kind->value, $kinds))->get() as $page) {
            foreach ($page->translations as $translation) {
                if (! $this->isUntouched($page, $translation)) {
                    continue;
                }

                $translation->blocks = $this->blocks($page->kind, $translation->locale);
                $translation->save();

                $publishing->publish($page, $translation->locale);
            }
        }
    }

    /**
     * Çeviri tohumdan beri hiç düzenlenmedi mi? Karşılaştırma sayfası eskiden bloksuz yayımlanıyordu; gövdesi boş kalmış
     * yayımlı çeviri de (editör içerik yazmamıştır) varsayılan tabloyla doldurulur.
     */
    private function isUntouched(Page $page, PageTranslation $translation): bool
    {
        if ($page->kind === PageKind::Compare && blank($translation->blocks)) {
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

    /** @return list<array{type: string, data: array<string, mixed>}> */
    private function blocks(PageKind $kind, string $locale): array
    {
        $text = fn (string $key): string => trans('site_defaults.'.$key, [], $locale);
        $policy = app(SiteUrlPolicy::class);
        $link = fn (PageKind $target): string => $policy->path($locale, trans('site.system_slugs.'.$target->value, [], $locale));

        return match (true) {
            $kind === PageKind::Home => [
                ['type' => 'hero', 'data' => [
                    'title' => $text('home.title'),
                    'subtitle' => $text('home.subtitle'),
                    'buttons' => [
                        ['label' => $text('home.primary'), 'url' => $link(PageKind::Pricing), 'style' => 'primary'],
                        ['label' => $text('home.secondary'), 'url' => $link(PageKind::Contact), 'style' => 'secondary'],
                    ],
                ]],
                ['type' => 'cta_banner', 'data' => [
                    'title' => $text('home.cta_title'),
                    'text' => $text('home.cta_text'),
                    'buttons' => [['label' => $text('home.secondary'), 'url' => $link(PageKind::Contact), 'style' => 'primary']],
                ]],
            ],
            $kind === PageKind::Pricing => [
                ['type' => 'pricing_table', 'data' => [
                    'title' => $text('pricing.title'),
                    'intro' => $text('pricing.intro'),
                    'footnote' => $text('pricing.footnote'),
                ]],
            ],
            $kind === PageKind::Compare => [
                ['type' => 'compare_table', 'data' => [
                    'title' => $text('compare.title'),
                    'intro' => $text('compare.intro'),
                ]],
            ],
            $kind === PageKind::Contact => [
                ['type' => 'contact_form', 'data' => [
                    'title' => $text('contact.title'),
                    'intro' => $text('contact.intro'),
                    'form_key' => 'contact',
                    'show_phone' => true,
                    'show_company' => true,
                    'consent_version' => 'v1',
                ]],
            ],
            in_array($kind, self::LEGAL, true) => [
                ['type' => 'rich_text', 'data' => ['body' => $text('legal.'.$kind->value)]],
            ],
            default => [],
        };
    }
}
