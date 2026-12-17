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
 * İçeriğin dil içindeki yolunu hesaplar (dil öneki hariç); yayımda olmayan içerik için null döner.
 *
 * Adresler DÜZdür: hiçbir içerik üst sayfasının ya da dizin sayfasının yolunu önek olarak taşımaz.
 *  - Sayfa: yalnız kendi slug'ı (`/web-tasarim/`); ana sayfa dil köküdür. Hiyerarşi menü ve konum yolunda yaşar, adreste değil.
 *  - Yazı ve plan/modül profili: yalnız kendi slug'ı (`/erp-ve-crm-ayni-platformda/`).
 *  - Kategori/etiket/yazar arşivi: dile özgü tür kelimesi + slug (`/etiket/erp/`). Tür kelimesi kalır: arşiv slug'ları
 *    (örn. "erp" etiketi) sayfa slug'larıyla aynı olabilir, tek parçalı adreste çakışırdı.
 * Erişilebilirlik hiyerarşiden gelmeye devam eder: üst sayfası ya da dizin sayfası o dilde yayımda olmayan içerik erişilemez sayılır.
 * Slug'lar dil içinde tekildir; çakışma yayında `SlugConflictException` ile durdurulur (`SiteRouteRegistrar`).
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

        // Zincirdeki her sayfa o dilde yayımda olmalı; adres ise yalnız sayfanın kendi slug'ıdır.
        foreach ($lineage as $step) {
            if ($step->publishedTranslationFor($locale) === null) {
                return null;
            }
        }

        return match ($page->kind) {
            PageKind::Home => '',
            PageKind::Search => (string) config('site.segments.search'),
            default => $page->publishedTranslationFor($locale)?->contentSlug(),
        };
    }

    private function postPath(Post $post, string $locale): ?string
    {
        $translation = $post->publishedTranslationFor($locale);
        $base = $this->indexPath(PageKind::BlogIndex, $locale);

        return $translation === null || $base === null ? null : $translation->contentSlug();
    }

    private function categoryPath(PostCategory $category, string $locale): ?string
    {
        if ($category->trashed() || ! $category->is_active) {
            return null;
        }

        return $this->taxonomyPath($locale, 'category', $category->getTranslation('slug', $locale, false));
    }

    /** Sınıflandırma arşivi yolu: `{tür kelimesi}/{slug}`; blog dizin sayfası o dilde yayımda olmalıdır. */
    private function taxonomyPath(string $locale, string $segmentKey, ?string $slug): ?string
    {
        if ($this->indexPath(PageKind::BlogIndex, $locale) === null || blank($slug)) {
            return null;
        }

        return $this->join(trans("site.segments.{$segmentKey}", [], $locale), $slug);
    }

    private function profilePath(CatalogProfile $profile, string $locale): ?string
    {
        $translation = $profile->publishedTranslationFor($locale);
        $base = $this->indexPath($profile->profilable_type->indexPageKind(), $locale);

        return $translation === null || $base === null ? null : $translation->contentSlug();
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
