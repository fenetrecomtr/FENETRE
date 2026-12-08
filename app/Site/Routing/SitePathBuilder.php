<?php

namespace App\Site\Routing;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Author;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\Tag;
use Illuminate\Database\Eloquent\Model;

/**
 * İçeriğin dil içindeki tam yolunu hesaplar (dil öneki hariç); yayımda olmayan içerik için null döner.
 *
 *  - Sayfa: üst sayfaların slug'ları + kendi slug'ı (ana sayfa dil köküdür).
 *  - Yazı/kategori/etiket/yazar: blog dizin sayfasının yolu + (gerekirse) dile özgü ara kelime + slug.
 *  - Plan/modül profili: fiyat ya da modül dizin sayfasının yolu + profil slug'ı.
 * Dizin sayfası o dilde yayımda değilse bağlı içerik de erişilemez sayılır.
 */
final class SitePathBuilder
{
    public function pathFor(Model $content, string $locale): ?string
    {
        return match (true) {
            $content instanceof Page => $this->pagePath($content, $locale),
            $content instanceof Post => $this->postPath($content, $locale),
            $content instanceof PostCategory => $this->categoryPath($content, $locale),
            $content instanceof Tag => $this->taxonomyPath($locale, 'tag', $content->getTranslation('slug', $locale, false)),
            $content instanceof Author => $content->is_active && ! $content->trashed()
                ? $this->taxonomyPath($locale, 'author', $content->slug)
                : null,
            $content instanceof CatalogProfile => $this->profilePath($content, $locale),
            default => null,
        };
    }

    private function pagePath(Page $page, string $locale): ?string
    {
        if ($page->trashed()) {
            return null;
        }

        $lineage = $page->lineage();

        // Üst sayfası silinmiş (zincir kökte bitmiyor) sayfa erişilemezdir.
        if ($lineage[0]->parent_id !== null) {
            return null;
        }

        $segments = [];

        foreach ($lineage as $step) {
            $translation = $step->publishedTranslationFor($locale);

            if ($translation === null) {
                return null;
            }

            if ($step->kind === PageKind::Home) {
                continue;
            }

            $segments[] = $step->kind === PageKind::Search ? (string) config('site.segments.search') : $translation->contentSlug();
        }

        return implode('/', $segments);
    }

    private function postPath(Post $post, string $locale): ?string
    {
        $translation = $post->publishedTranslationFor($locale);
        $base = $this->indexPath(PageKind::BlogIndex, $locale);

        return $translation === null || $base === null ? null : $this->join($base, $translation->contentSlug());
    }

    private function categoryPath(PostCategory $category, string $locale): ?string
    {
        if ($category->trashed() || ! $category->is_active) {
            return null;
        }

        return $this->taxonomyPath($locale, 'category', $category->getTranslation('slug', $locale, false));
    }

    /** Blog altındaki sınıflandırma yolu: `{blog}/{ara kelime}/{slug}`. */
    private function taxonomyPath(string $locale, string $segmentKey, ?string $slug): ?string
    {
        $base = $this->indexPath(PageKind::BlogIndex, $locale);

        if ($base === null || blank($slug)) {
            return null;
        }

        return $this->join($base, trans("site.segments.{$segmentKey}", [], $locale), $slug);
    }

    private function profilePath(CatalogProfile $profile, string $locale): ?string
    {
        $translation = $profile->publishedTranslationFor($locale);
        $base = $this->indexPath($profile->profilable_type->indexPageKind(), $locale);

        return $translation === null || $base === null ? null : $this->join($base, $translation->contentSlug());
    }

    /** Verilen türdeki sistem sayfasının (dizin sayfası) dildeki yolu; yayımda değilse null. */
    public function indexPath(PageKind $kind, string $locale): ?string
    {
        $page = Page::query()->where('kind', $kind->value)->first();

        return $page === null ? null : $this->pagePath($page, $locale);
    }

    private function join(string ...$parts): string
    {
        return implode('/', array_filter($parts, fn (string $part): bool => $part !== ''));
    }
}
