<?php

namespace App\Support\Cms;

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqGroup;
use App\Support\Media\MediaFolders;

/**
 * Tohumlanan genel sayfaların (ana sayfa, ERP, CRM, hakkımızda) blok listelerini kurar. Metinler
 * `lang/{dil}/cms_seed.php` içindedir; burada yalnızca yapı (hangi blok, hangi sırada, hangi ikon/görsel) bulunur.
 */
final class SeedPageBlocks
{
    /** Sık sorulan sorular grubunun anahtarı (`CmsFaqSeeder` aynı anahtarla oluşturur). */
    public const FAQ_GROUP = 'general';

    /** Özellik ızgaralarının ikonları (Heroicons, dilden bağımsız). */
    private const HOME_ICONS = ['users', 'banknotes', 'cube', 'device-phone-mobile', 'globe-alt', 'shield-check'];

    private const ERP_ICONS = ['banknotes', 'cube', 'receipt-percent', 'building-storefront', 'document-text', 'chart-bar', 'bell', 'magnifying-glass'];

    private const CRM_ICONS = ['user-group', 'identification', 'calendar-days', 'chat-bubble-left-right', 'briefcase', 'lifebuoy'];

    private const ABOUT_ICONS = ['shield-check', 'language', 'key', 'wrench-screwdriver'];

    public function __construct(
        private readonly SeedText $text,
        private readonly SeedMedia $media,
    ) {}

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function for(PageKind $kind, string $locale): array
    {
        return match ($kind) {
            PageKind::Home => $this->home($locale),
            PageKind::ProductErp => $this->erp($locale),
            PageKind::ProductCrm => $this->crm($locale),
            PageKind::About => $this->about($locale),
            default => [],
        };
    }

    /** Sayfanın arama motoru özeti (sayfa özeti alanı ve meta açıklama). */
    public function summary(PageKind $kind, string $locale): string
    {
        return $this->text->get('cms_seed.'.$this->group($kind).'.summary', $locale);
    }

    /** Sayfanın SEO başlığı. */
    public function seoTitle(PageKind $kind, string $locale): string
    {
        return $this->text->get('cms_seed.'.$this->group($kind).'.seo_title', $locale);
    }

    /** Sayfanın yapısal veri türü. */
    public function schemaType(PageKind $kind): string
    {
        return match ($kind) {
            PageKind::ProductErp, PageKind::ProductCrm => 'SoftwareApplication',
            PageKind::About => 'AboutPage',
            default => 'WebPage',
        };
    }

    /**
     * Ana sayfa: rakamlar, özellikler, iki görselli anlatım, adımlar, galeri, modüller, yazılar, sorular. Ana sayfa, ERP ve CRM
     * sayfalarının bölüm sırası ve bileşimi bilinçli olarak farklıdır; art arda gezen ziyaretçi aynı sayfayı üç kez görmez.
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function home(string $locale): array
    {
        $t = fn (string $key): string => $this->text->get('cms_seed.home.'.$key, $locale);
        $list = fn (string $key): array => $this->text->group('cms_seed.home.'.$key, $locale);
        $heroImage = $this->image('home-hero', 'home_overview', 'overview');

        return [
            ['type' => 'hero', 'data' => [
                'badge' => $t('hero.badge'),
                'title' => $t('hero.title'),
                'subtitle' => $t('hero.subtitle'),
                'buttons' => [
                    ['label' => $t('hero.primary'), 'url' => $this->text->link(PageKind::Pricing, $locale), 'style' => 'primary'],
                    ['label' => $t('hero.secondary'), 'url' => $this->text->link(PageKind::Contact, $locale), 'style' => 'secondary'],
                ],
                'image' => $heroImage,
                'image_alt' => $t('hero.image_alt'),
            ]],
            ['type' => 'stats', 'data' => ['title' => $t('stats.title'), 'items' => $list('stats.items')]],
            ['type' => 'feature_grid', 'data' => [
                'title' => $t('features.title'),
                'intro' => $t('features.intro'),
                'columns' => '3',
                'items' => $this->withIcons($list('features.items'), self::HOME_ICONS),
            ]],
            $this->split('home.split_a', $locale, 'portal', 'portals', 'right', PageKind::ProductCrm),
            ['type' => 'steps', 'data' => ['title' => $t('steps.title'), 'items' => $list('steps.items'), 'as_how_to' => true]],
            $this->split('home.split_b', $locale, 'report', 'reports', 'left', PageKind::ProductErp),
            ['type' => 'screenshot_gallery', 'data' => ['title' => $t('gallery.title'), 'area' => 'crm']],
            ['type' => 'module_grid', 'data' => ['title' => $t('modules.title'), 'intro' => $t('modules.intro'), 'module_keys' => [], 'show_prices' => false]],
            ['type' => 'latest_posts', 'data' => ['title' => $t('posts.title'), 'count' => 3]],
            $this->faq($t('faq.title'), $t('faq.intro'), true),
            $this->cta('home.cta', $locale),
        ];
    }

    /**
     * ERP: önce süreç (giriş + adımlar), sonra iki görselli anlatım ve aralarında özellik ızgarası, ardından ekranlar.
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function erp(string $locale): array
    {
        $t = fn (string $key): string => $this->text->get('cms_seed.erp.'.$key, $locale);
        $list = fn (string $key): array => $this->text->group('cms_seed.erp.'.$key, $locale);

        return [
            $this->hero('erp', $locale, 'dashboard'),
            ['type' => 'section_intro', 'data' => ['eyebrow' => $t('intro.eyebrow'), 'title' => $t('intro.title'), 'text' => $t('intro.text')]],
            ['type' => 'steps', 'data' => ['title' => $t('steps.title'), 'items' => $list('steps.items'), 'as_how_to' => false]],
            $this->split('erp.split_a', $locale, 'table', 'erp_sales', 'right', PageKind::Pricing),
            ['type' => 'feature_grid', 'data' => [
                'title' => $t('features.title'),
                'intro' => $t('features.intro'),
                'columns' => '4',
                'items' => $this->withIcons($list('features.items'), self::ERP_ICONS),
            ]],
            $this->split('erp.split_b', $locale, 'board', 'erp_stock', 'left', PageKind::ModulesIndex),
            ['type' => 'screenshot_gallery', 'data' => ['title' => $t('gallery.title'), 'area' => 'erp']],
            ['type' => 'callout', 'data' => ['variant' => 'info', 'title' => $t('callout.title'), 'body' => $t('callout.body')]],
            $this->cta('erp.cta', $locale),
        ];
    }

    /**
     * CRM: önce müşteri hikâyesi (görselli anlatım), sonra yetenekler ve portallar; sayfa sık sorulan sorularla kapanır.
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function crm(string $locale): array
    {
        $t = fn (string $key): string => $this->text->get('cms_seed.crm.'.$key, $locale);
        $list = fn (string $key): array => $this->text->group('cms_seed.crm.'.$key, $locale);

        return [
            $this->hero('crm', $locale, 'detail'),
            $this->split('crm.split_a', $locale, 'board', 'crm_activities', 'right', PageKind::ProductErp),
            ['type' => 'section_intro', 'data' => ['eyebrow' => $t('intro.eyebrow'), 'title' => $t('intro.title'), 'text' => $t('intro.text')]],
            ['type' => 'feature_grid', 'data' => [
                'title' => $t('features.title'),
                'intro' => $t('features.intro'),
                'columns' => '3',
                'items' => $this->withIcons($list('features.items'), self::CRM_ICONS),
            ]],
            $this->split('crm.split_b', $locale, 'portal', 'crm_portals', 'left', PageKind::ModulesIndex),
            ['type' => 'screenshot_gallery', 'data' => ['title' => $t('gallery.title'), 'area' => 'crm']],
            ['type' => 'callout', 'data' => ['variant' => 'tip', 'title' => $t('callout.title'), 'body' => $t('callout.body')]],
            $this->faq($this->text->get('cms_seed.home.faq.title', $locale), $this->text->get('cms_seed.home.faq.intro', $locale), true),
            $this->cta('crm.cta', $locale),
        ];
    }

    /** @return list<array{type: string, data: array<string, mixed>}> */
    private function about(string $locale): array
    {
        $t = fn (string $key): string => $this->text->get('cms_seed.about.'.$key, $locale);

        // Giriş bloğu yoktur: Hakkımızda da diğer yardımcı sayfalar gibi sayfa başlığıyla açılır.
        return [
            ['type' => 'rich_text', 'data' => ['body' => $t('story.body')]],
            ['type' => 'feature_grid', 'data' => [
                'title' => $t('principles.title'),
                'columns' => '2',
                'items' => $this->withIcons($this->text->group('cms_seed.about.principles.items', $locale), self::ABOUT_ICONS),
            ]],
            $this->cta('about.cta', $locale),
        ];
    }

    /**
     * Ürün sayfası girişi: iki düğme (fiyatlar, iletişim) ve şematik ürün görseli.
     *
     * @return array{type: string, data: array<string, mixed>}
     */
    private function hero(string $group, string $locale, string $variant): array
    {
        $t = fn (string $key): string => $this->text->get('cms_seed.'.$group.'.hero.'.$key, $locale);

        return ['type' => 'hero', 'data' => [
            'badge' => $t('badge'),
            'title' => $t('title'),
            'subtitle' => $t('subtitle'),
            'buttons' => [
                ['label' => $t('primary'), 'url' => $this->text->link(PageKind::Pricing, $locale), 'style' => 'primary'],
                ['label' => $t('secondary'), 'url' => $this->text->link(PageKind::Contact, $locale), 'style' => 'secondary'],
            ],
            'image' => $this->image($group.'-hero', $group.'_overview', $variant),
            'image_alt' => $this->text->get('cms_seed.images.'.$group.'_overview', $locale),
        ]];
    }

    /**
     * Görselli iki sütunlu bölüm: başlık, metin, üç-dört madde ve bir sayfaya çağrı bağlantısı.
     *
     * @return array{type: string, data: array<string, mixed>}
     */
    private function split(string $group, string $locale, string $variant, string $imageKey, string $position, PageKind $target): array
    {
        $t = fn (string $key): string => $this->text->get('cms_seed.'.$group.'.'.$key, $locale);

        return ['type' => 'feature_split', 'data' => [
            'title' => $t('title'),
            'text' => $t('text'),
            'bullets' => array_values($this->text->group('cms_seed.'.$group.'.bullets', $locale)),
            'image' => $this->image(str_replace('_', '-', $imageKey).'-feature', $imageKey, $variant),
            'image_alt' => $this->text->get('cms_seed.images.'.$imageKey, $locale),
            'image_position' => $position,
            'cta_label' => $t('cta'),
            'cta_url' => $this->text->link($target, $locale),
        ]];
    }

    /** @return array{type: string, data: array<string, mixed>} */
    private function faq(string $title, string $intro, bool $onlyFeatured): array
    {
        $group = FaqGroup::query()->where('key', self::FAQ_GROUP)->first();

        return ['type' => 'faq', 'data' => [
            'title' => $title,
            'intro' => $intro,
            'group_id' => $group?->getKey(),
            'only_featured' => $onlyFeatured,
        ]];
    }

    /** @return array{type: string, data: array<string, mixed>} */
    private function cta(string $group, string $locale): array
    {
        $t = fn (string $key): string => $this->text->get('cms_seed.'.$group.'.'.$key, $locale);

        return ['type' => 'cta_banner', 'data' => [
            'title' => $t('title'),
            'text' => $t('text'),
            'buttons' => [
                ['label' => $t('primary'), 'url' => $this->text->link(PageKind::Contact, $locale), 'style' => 'primary'],
                ['label' => $t('secondary'), 'url' => $this->text->link(PageKind::Pricing, $locale), 'style' => 'secondary'],
            ],
            'background' => 'brand',
        ]];
    }

    /**
     * Metin listesine ikon ekler (sıra eşleşmesi).
     *
     * @param  array<int|string, mixed>  $items
     * @param  list<string>  $icons
     * @return list<array<string, mixed>>
     */
    private function withIcons(array $items, array $icons): array
    {
        $result = [];

        foreach (array_values($items) as $index => $item) {
            $result[] = [...(array) $item, 'icon' => 'heroicon-o-'.($icons[$index] ?? 'squares-2x2')];
        }

        return $result;
    }

    /** Sayfa görselini `erp-crm/` klasörüne ekler (yoksa) ve kimliğini döndürür. */
    private function image(string $name, string $altKey, string $variant): int
    {
        $alt = [];

        foreach (array_keys(config('locales.supported')) as $code) {
            $alt[$code] = $this->text->get('cms_seed.images.'.$altKey, $code);
        }

        return $this->media->library(
            $name.'.svg',
            SeedPlaceholderArt::screen($variant),
            'cms-pages',
            $alt,
            SeedPlaceholderArt::SCREEN_WIDTH,
            SeedPlaceholderArt::SCREEN_HEIGHT,
            MediaFolders::ERP_CRM,
        )->getKey();
    }

    private function group(PageKind $kind): string
    {
        return match ($kind) {
            PageKind::ProductErp => 'erp',
            PageKind::ProductCrm => 'crm',
            PageKind::About => 'about',
            default => 'home',
        };
    }
}
