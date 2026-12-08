<?php

namespace App\Site\Seo\Sitemap;

use App\Models\Cms\Author;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\Tag;

/** Site haritası kaynakları: her biri bir içerik türüne ve yol dizinindeki takma adına karşılık gelir. */
enum SitemapSource: string
{
    case Page = 'page';
    case Post = 'post';
    case Category = 'category';
    case Tag = 'tag';
    case Author = 'author';
    case Catalog = 'catalog';

    /** `site_routes.routable_type` / `seo_meta.seoable_type` takma adı (SiteServiceProvider morph haritası). */
    public function morphAlias(): string
    {
        return match ($this) {
            self::Page => 'cms_page',
            self::Post => 'cms_post',
            self::Category => 'cms_post_category',
            self::Tag => 'cms_tag',
            self::Author => 'cms_author',
            self::Catalog => 'cms_catalog_profile',
        };
    }

    /** @return class-string<Page|Post|PostCategory|Tag|Author|CatalogProfile> */
    public function modelClass(): string
    {
        return match ($this) {
            self::Page => Page::class,
            self::Post => Post::class,
            self::Category => PostCategory::class,
            self::Tag => Tag::class,
            self::Author => Author::class,
            self::Catalog => CatalogProfile::class,
        };
    }

    /**
     * Dil satırı modeli ve ana kayda bağlayan alan; dil satırı olmayan türlerde null (son değişiklik `updated_at`'ten gelir).
     *
     * @return array{0: class-string, 1: string}|null
     */
    public function translation(): ?array
    {
        return match ($this) {
            self::Page => [PageTranslation::class, 'page_id'],
            self::Post => [PostTranslation::class, 'post_id'],
            self::Catalog => [CatalogProfileTranslation::class, 'profile_id'],
            default => null,
        };
    }
}
