<?php

namespace App\Support\Cms;

use App\Enums\Cms\PageKind;

/**
 * Modül pazarlama profillerinin içeriği. Metinler `lang/{dil}/cms_seed_modules.php` içindedir; bu sınıf katalogdaki
 * modül anahtarını içerik anahtarına eşler ve profil bloklarını kurar. İçeriği olmayan modül atlanır.
 */
final class SeedModuleContent
{
    /** Katalogda farklı yazılmış modül anahtarı => içerik anahtarı. */
    private const ALIASES = [
        'manufacturing' => 'production',
        'field_service' => 'service_field',
        'projects' => 'project',
    ];

    /** İçeriği hazır modüller. */
    private const KEYS = ['production', 'service_field', 'hr', 'accounting', 'automation', 'project'];

    public function __construct(private readonly SeedText $text) {}

    /** Katalog anahtarına karşılık gelen içerik anahtarı; içerik yoksa null. */
    public function contentKey(string $moduleKey): ?string
    {
        $key = self::ALIASES[$moduleKey] ?? $moduleKey;

        return in_array($key, self::KEYS, true) ? $key : null;
    }

    /**
     * @return array{slug: string, headline: string, tagline: string, summary: string, seo_title: string, features: list<array<string, mixed>>, blocks: list<array<string, mixed>>}
     */
    public function for(string $contentKey, string $locale): array
    {
        $t = fn (string $key): string => $this->text->get('cms_seed_modules.modules.'.$contentKey.'.'.$key, $locale);

        return [
            'slug' => $t('slug'),
            'headline' => $t('headline'),
            'tagline' => $t('tagline'),
            'summary' => $t('summary'),
            'seo_title' => $t('seo_title'),
            'features' => array_values($this->text->group('cms_seed_modules.modules.'.$contentKey.'.features', $locale)),
            'blocks' => [
                // Giriş bloğu: profil sayfası ayrıca sayfa başlığı basmaz, H1 bu bloktan gelir.
                ['type' => 'hero', 'data' => [
                    'title' => $t('headline'),
                    'subtitle' => $t('tagline'),
                    'buttons' => [
                        ['label' => $this->text->get('cms_seed_modules.cta.primary', $locale), 'url' => $this->text->link(PageKind::Contact, $locale), 'style' => 'primary'],
                        ['label' => $this->text->get('cms_seed_modules.cta.secondary', $locale), 'url' => $this->text->link(PageKind::Pricing, $locale), 'style' => 'secondary'],
                    ],
                ]],
                ['type' => 'rich_text', 'data' => ['body' => $t('body')]],
                ['type' => 'cta_banner', 'data' => [
                    'title' => $this->text->get('cms_seed_modules.cta.title', $locale),
                    'text' => $this->text->get('cms_seed_modules.cta.text', $locale),
                    'buttons' => [
                        ['label' => $this->text->get('cms_seed_modules.cta.primary', $locale), 'url' => $this->text->link(PageKind::Contact, $locale), 'style' => 'primary'],
                        ['label' => $this->text->get('cms_seed_modules.cta.secondary', $locale), 'url' => $this->text->link(PageKind::Pricing, $locale), 'style' => 'secondary'],
                    ],
                    'background' => 'brand',
                ]],
            ],
        ];
    }
}
