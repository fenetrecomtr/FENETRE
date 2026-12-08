<?php

namespace App\Support\Cms;

use App\Models\Cms\CatalogProfile;
use App\Models\Cms\Page;
use App\Models\Cms\Post;

/**
 * Tohumlanan içeriğe dil başına SEO satırı yazar: başlık, açıklama, sosyal paylaşım alanları ve yapısal veri türü.
 * Var olan satıra dokunmaz; editörün panelde yazdığı SEO tohumla ezilmez.
 */
final class SeedSeo
{
    /**
     * @param  Page|Post|CatalogProfile  $content  Dil başına SEO satırı taşıyan içerik.
     */
    public function write(Page|Post|CatalogProfile $content, string $locale, string $title, string $description, string $schemaType, string $ogType = 'website'): void
    {
        $content->seo()->firstOrCreate(
            ['locale' => $locale],
            [
                'title' => $title,
                'description' => $description,
                'og_title' => $title,
                'og_description' => $description,
                'og_type' => $ogType,
                'schema_type' => $schemaType,
            ],
        );
    }
}
