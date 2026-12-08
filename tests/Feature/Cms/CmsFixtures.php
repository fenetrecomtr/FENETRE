<?php

namespace Tests\Feature\Cms;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;

/** CMS testlerinin ortak veri kurucuları: dil => slug eşlemesinden yayımlı içerik üretir. */
final class CmsFixtures
{
    /**
     * Sayfa ve dil satırları oluşturur.
     *
     * @param  array<string, string>  $slugs  Dil => slug
     */
    public static function page(PageKind $kind, array $slugs, bool $published = true, ?Page $parent = null): Page
    {
        $page = Page::factory()->state(['kind' => $kind, 'key' => $kind->isSystem() ? $kind->value : null, 'parent_id' => $parent?->getKey()])->create();

        foreach ($slugs as $locale => $slug) {
            $factory = PageTranslation::factory()->locale($locale)->state(['page_id' => $page->getKey(), 'slug' => $slug, 'title' => ucfirst($slug)]);
            $factory->when($published, fn ($f) => $f->published())->create();
        }

        return $page->refresh();
    }

    /**
     * Yazı ve dil satırları oluşturur.
     *
     * @param  array<string, string>  $slugs  Dil => slug
     */
    public static function post(array $slugs, bool $published = true): Post
    {
        $post = Post::factory()->create();

        foreach ($slugs as $locale => $slug) {
            $factory = PostTranslation::factory()->locale($locale)->state(['post_id' => $post->getKey(), 'slug' => $slug, 'title' => ucfirst($slug)]);
            $factory->when($published, fn ($f) => $f->published())->create();
        }

        return $post->refresh();
    }
}
