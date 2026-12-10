<?php

namespace App\Site\Routing;

use App\Enums\Cms\CatalogSubject;
use App\Enums\Cms\PageKind;
use App\Models\Cms\Author;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\SiteRoute;
use App\Models\Cms\Tag;
use App\Site\Exceptions\SlugConflictException;
use App\Support\Lang\Locales;
use App\Support\Seo\SeoEpoch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Yayımlanan içeriği yol dizinine (`site_routes`) işler.
 *
 * Kurallar:
 *  - Her içeriğin dil başına en çok bir güncel yolu vardır; yol değişince eski yol tarihçeye (301 kaynağı) geçer.
 *  - Aynı dilde aynı yol iki içeriğe verilemez: başka bir içeriğin GÜNCEL yolu `SlugConflictException` verir,
 *    başka bir içeriğin ESKİ (tarihçe) yolu ise yeni sahibine geçer.
 *  - İçerik yayından kalkınca güncel satır tarihçeye alınır; çözümleyici bunu 404/410 olarak yorumlar.
 */
final class SiteRouteRegistrar
{
    public function __construct(
        private readonly SitePathBuilder $paths,
        private readonly SlugGuard $guard,
    ) {}

    /**
     * Tek içeriğin yollarını içerik durumuyla eşitler.
     *
     * @param  list<string>|null  $locales  Boşsa desteklenen tüm diller.
     * @return int Değişen dil sayısı.
     */
    public function sync(Model $content, ?array $locales = null): int
    {
        $locales ??= Locales::codes();

        $changed = DB::transaction(function () use ($content, $locales): int {
            $count = 0;

            foreach ($locales as $locale) {
                $count += $this->syncLocale($content, $locale) ? 1 : 0;
            }

            return $count;
        });

        if ($changed > 0) {
            DB::afterCommit(static fn (): int => SeoEpoch::bump());
        }

        return $changed;
    }

    /**
     * İçeriği ve yolu ona bağlı içerikleri eşitler (üst sayfa slug'ı değişince alt sayfalar; blog/fiyat/modül
     * dizin sayfası değişince yazılar, kategoriler, etiketler, yazarlar, profiller).
     *
     * @param  list<string>|null  $locales
     */
    public function syncWithDependents(Model $content, ?array $locales = null): int
    {
        return DB::transaction(function () use ($content, $locales): int {
            $changed = $this->sync($content, $locales);

            foreach ($this->dependentsOf($content) as $dependent) {
                $changed += $this->sync($dependent, $locales);
            }

            return $changed;
        });
    }

    /** İçerik silindiğinde tüm güncel yollarını tarihçeye alır (404/410 verir, 301 vermez). */
    public function release(Model $content): void
    {
        $released = SiteRoute::query()
            ->where('routable_type', $content->getMorphClass())
            ->where('routable_id', $content->getKey())
            ->where('is_current', true)
            ->update(['is_current' => false]);

        if ($released > 0) {
            DB::afterCommit(static fn (): int => SeoEpoch::bump());
        }
    }

    /**
     * Güncel yolları içerikten yeniden kurar: mevcut güncel satırlar önce tarihçeye alınır, ardından içerik başına güncel yol
     * yeniden işaretlenir ya da (yolu değişmişse) yenisi eklenir; tarihçe satırları korunur.
     *
     * @return int Yazılan güncel yol sayısı.
     */
    public function rebuild(): int
    {
        return DB::transaction(function (): int {
            // Silinmez, tarihçeye alınır: yolu değişen içeriğin önceki adresi 404 yerine 301 kaynağı olarak kalır.
            SiteRoute::query()->where('is_current', true)->update(['is_current' => false]);
            SiteUrlGenerator::invalidate();

            foreach ($this->everyRoutable() as $content) {
                $this->sync($content);
            }

            return SiteRoute::query()->where('is_current', true)->count();
        });
    }

    private function syncLocale(Model $content, string $locale): bool
    {
        $type = $content->getMorphClass();
        $path = $this->paths->pathFor($content, $locale);

        $current = SiteRoute::query()
            ->where('routable_type', $type)->where('routable_id', $content->getKey())
            ->where('locale', $locale)->where('is_current', true)
            ->lockForUpdate()->first();

        if ($path === null) {
            $current?->update(['is_current' => false]);

            return $current !== null;
        }

        if ($current?->path === $path) {
            return false;
        }

        $this->guard->assertPathAllowed($path, allowReserved: $content instanceof Page && $content->kind === PageKind::Search);

        $occupant = SiteRoute::query()->where('locale', $locale)->where('path', $path)->lockForUpdate()->first();

        if ($occupant !== null && ! $this->belongsTo($occupant, $type, $content)) {
            if ($occupant->is_current) {
                throw new SlugConflictException($locale, $path);
            }

            // Başka içeriğin eski yolu: yeni sahibi alır (artık o eski adrese yönlendirme yapılmaz).
            $occupant->delete();
            $occupant = null;
        }

        $current?->update(['is_current' => false]);

        if ($occupant !== null) {
            $occupant->update(['is_current' => true]);
        } else {
            SiteRoute::query()->create([
                'locale' => $locale,
                'path' => $path,
                'routable_type' => $type,
                'routable_id' => $content->getKey(),
                'is_current' => true,
            ]);
        }

        return true;
    }

    private function belongsTo(SiteRoute $route, string $type, Model $content): bool
    {
        return $route->routable_type === $type && $route->routable_id === $content->getKey();
    }

    /**
     * Yolu içeriğin yoluna bağlı kayıtlar (alt sayfalar; blog/fiyat/modül dizin sayfasındaki yazı, kategori, etiket,
     * yazar ve profiller). Arama dizini de bu kümeyi yeniden eşitler.
     *
     * @return iterable<Model>
     */
    public function dependentsOf(Model $content): iterable
    {
        if (! $content instanceof Page) {
            return;
        }

        foreach ($content->children()->get() as $child) {
            yield $child;

            yield from $this->dependentsOf($child);
        }

        $query = match ($content->kind) {
            PageKind::BlogIndex => [Post::query(), PostCategory::query(), Tag::query(), Author::query()],
            PageKind::Pricing => [CatalogProfile::query()->where('profilable_type', CatalogSubject::Plan->value)],
            PageKind::ModulesIndex => [CatalogProfile::query()->where('profilable_type', CatalogSubject::Module->value)],
            default => [],
        };

        foreach ($query as $builder) {
            yield from $builder->lazyById();
        }
    }

    /** @return iterable<Model> */
    private function everyRoutable(): iterable
    {
        foreach ([Page::class, Post::class, PostCategory::class, Tag::class, Author::class, CatalogProfile::class] as $class) {
            yield from $class::query()->lazyById();
        }
    }
}
