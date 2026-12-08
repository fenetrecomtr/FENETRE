<?php

namespace App\Support\Cms;

use App\Support\Media\MediaFolders;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Blog tohumunun yapısı: kategoriler, etiketler ve yazı tanımları (kategori, etiketler, yayın tarihi, kapak çizimi).
 * Metinler `lang/{dil}/cms_seed_blog.php` ve `cms_seed.php` içindedir.
 */
final class SeedBlogContent
{
    /** Kategori anahtarları (`cms_seed.categories.*`). */
    public const CATEGORIES = ['erp_crm', 'licensing', 'tips'];

    /** Etiket anahtarları (`cms_seed.tags.*`). */
    public const TAGS = ['erp', 'crm', 'licensing', 'updates', 'currency', 'portals', 'migration'];

    /**
     * Yazı anahtarı => kategori, etiketler, yayın tarihinin kaç gün önce olduğu, öne çıkarma.
     *
     * @var array<string, array{category: string, tags: list<string>, days_ago: int, featured: bool}>
     */
    public const POSTS = [
        'erp_and_crm' => ['category' => 'erp_crm', 'tags' => ['erp', 'crm'], 'days_ago' => 35, 'featured' => true],
        'self_hosted_licensing' => ['category' => 'licensing', 'tags' => ['licensing'], 'days_ago' => 28, 'featured' => false],
        'safe_updates' => ['category' => 'licensing', 'tags' => ['updates', 'licensing'], 'days_ago' => 21, 'featured' => false],
        'multi_currency' => ['category' => 'tips', 'tags' => ['currency', 'erp'], 'days_ago' => 14, 'featured' => false],
        'spreadsheet_migration' => ['category' => 'tips', 'tags' => ['migration', 'erp'], 'days_ago' => 8, 'featured' => false],
        'business_portals' => ['category' => 'erp_crm', 'tags' => ['portals', 'crm'], 'days_ago' => 3, 'featured' => false],
    ];

    public function __construct(
        private readonly SeedText $text,
        private readonly SeedMedia $media,
    ) {}

    /**
     * Yazının kapak görselini yazıya özgü klasöre (`blog/<yazi-anahtari>/cover.svg`) ekler (yoksa) ve kaydı döndürür.
     * Kapak çizimi yazının sırasına göre seçilir.
     *
     * @param  array<string, string>  $alt  Dil => alternatif metin.
     */
    public function cover(string $key, int $index, array $alt): Media
    {
        return $this->media->library(
            'cover.svg',
            SeedArtScenes::cover($index),
            'cms-posts',
            $alt,
            SeedArtScenes::WIDTH,
            SeedArtScenes::HEIGHT,
            MediaFolders::forPost(str_replace('_', '-', $key)),
        );
    }

    /**
     * Yazının tek dildeki alanları ve blokları.
     *
     * @return array{title: string, slug: string, excerpt: string, blocks: list<array<string, mixed>>}
     */
    public function post(string $key, string $locale, int $coverMediaId): array
    {
        $t = fn (string $field): string => $this->text->get('cms_seed_blog.posts.'.$key.'.'.$field, $locale);
        $title = $t('headline');

        return [
            'title' => $title,
            'slug' => $t('slug'),
            'excerpt' => $t('excerpt'),
            'blocks' => [
                ['type' => 'image', 'data' => ['media' => $coverMediaId, 'alt' => $title]],
                ['type' => 'rich_text', 'data' => ['body' => $t('body')]],
                ['type' => 'callout', 'data' => ['variant' => 'tip', 'title' => $t('callout_title'), 'body' => $t('callout_text')]],
            ],
        ];
    }
}
