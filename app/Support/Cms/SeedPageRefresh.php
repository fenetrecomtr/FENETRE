<?php

namespace App\Support\Cms;

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Settings\GeneralSettings;
use App\Site\Publishing\PublishingService;

/**
 * Dokunulmamış tohum sayfalarını yeni içeriğe taşır: ana sayfa, ERP, CRM ve Hakkımızda blokları, yasal sayfa taslakları ve
 * fiyat tablosunun eski başlığı ile dipnotu.
 * Yalnız eski tohum parmak iziyle (`SeedLegacy`) birebir eşleşen ve yayında olan çeviri değişir; editörün tek harf
 * değiştirdiği ya da yayından aldığı sayfa olduğu gibi kalır. İkinci çalıştırmada eşleşme kalmaz.
 */
final class SeedPageRefresh
{
    /** @var list<PageKind> */
    private const COMPOSED = [PageKind::Home, PageKind::ProductErp, PageKind::ProductCrm, PageKind::About];

    public function __construct(
        private readonly SeedPageBlocks $blocks,
        private readonly PublishingService $publishing,
        private readonly GeneralSettings $general,
    ) {}

    /** @return list<string> Yenilenen (ya da kuru çalıştırmada yenilenecek) sayfalar: `anahtar (dil)`. */
    public function compositions(bool $apply): array
    {
        $changed = [];

        foreach (self::COMPOSED as $kind) {
            foreach ($this->published($kind) as [$page, $translation]) {
                $known = SeedLegacy::PAGES[$kind->value][$translation->locale] ?? [];

                if (! in_array(SeedFingerprint::of($translation->blocks ?? [], $this->general->brand_name), $known, true)) {
                    continue;
                }

                if ($apply) {
                    $translation->blocks = $this->blocks->for($kind, $translation->locale);
                    $translation->save();
                    $this->publishing->publish($page, $translation->locale);
                }

                $changed[] = $kind->value.' ('.$translation->locale.')';
            }
        }

        return $changed;
    }

    /** @return list<string> Eski tohum taslağı hâlâ duran (ve güncel yapılandırılmış taslakla yenilenen) yasal sayfalar. */
    public function legal(bool $apply): array
    {
        $changed = [];

        foreach (array_keys(SeedLegacy::LEGAL) as $key) {
            $kind = PageKind::from($key);

            foreach ($this->published($kind) as [$page, $translation]) {
                $known = array_filter([
                    SeedLegacy::LEGAL[$key][$translation->locale] ?? null,
                    $translation->locale === 'fr' ? SeedLegacy::LEGAL_FR_UNSPACED[$key] : null,
                ]);

                if (! in_array(SeedFingerprint::of($translation->blocks ?? [], $this->general->brand_name), $known, true)) {
                    continue;
                }

                if ($apply) {
                    $translation->blocks = [['type' => 'rich_text', 'data' => ['body' => (string) trans('site_defaults.legal.'.$key, [], $translation->locale)]]];
                    $translation->save();
                    $this->publishing->publish($page, $translation->locale);
                }

                $changed[] = $key.' ('.$translation->locale.')';
            }
        }

        return $changed;
    }

    /** @return list<string> Fiyat tablosunda eski varsayılan başlığı ya da dipnotu hâlâ duran (ve yenilenen) diller. */
    public function pricing(bool $apply): array
    {
        $changed = [];
        $stale = ['title' => SeedLegacy::PRICING_TITLES, 'footnote' => SeedLegacy::PRICING_FOOTNOTES];

        foreach ($this->published(PageKind::Pricing) as [$page, $translation]) {
            $blocks = $translation->blocks ?? [];
            $touched = false;

            foreach ($blocks as $index => $block) {
                if (($block['type'] ?? null) !== 'pricing_table') {
                    continue;
                }

                foreach ($stale as $field => $hashes) {
                    $value = $block['data'][$field] ?? null;

                    if (is_string($value) && sha1($value) === ($hashes[$translation->locale] ?? null)) {
                        $blocks[$index]['data'][$field] = (string) trans('site_defaults.pricing.'.$field, [], $translation->locale);
                        $touched = true;
                    }
                }
            }

            if (! $touched) {
                continue;
            }

            if ($apply) {
                $translation->blocks = $blocks;
                $translation->save();
                $this->publishing->publish($page, $translation->locale);
            }

            $changed[] = PageKind::Pricing->value.' ('.$translation->locale.')';
        }

        return $changed;
    }

    /** @return list<array{0: Page, 1: PageTranslation}> */
    private function published(PageKind $kind): array
    {
        $page = Page::query()->where('key', $kind->value)->first();

        if ($page === null) {
            return [];
        }

        return $page->translations
            ->filter(fn (PageTranslation $translation): bool => $translation->status === PublishStatus::Published)
            ->map(fn (PageTranslation $translation): array => [$page, $translation])
            ->values()
            ->all();
    }
}
