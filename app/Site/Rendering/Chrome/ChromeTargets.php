<?php

namespace App\Site\Rendering\Chrome;

use App\Enums\Cms\PageKind;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\SiteRoute;
use App\Site\Routing\SiteUrlPolicy;

/**
 * Menü ve kabuk bağlantılarının hedeflerini (sayfa, katalog profili) TOPLU çözer: bir dil için yayımda olan hedeflerin
 * başlığı ve site yolu birkaç sorguyla yüklenir; öge sayısı arttıkça sorgu sayısı artmaz. Yayımda olmayan, silinmiş ya da
 * yolu henüz kurulmamış hedef bulunamaz (null) ve menüden düşer.
 *
 * @phpstan-type Target array{title: string, path: string, kind: string|null}
 */
final class ChromeTargets
{
    /** @var array<int, Target> */
    private array $pages = [];

    /** @var array<string, Target> Sayfa türü => hedef (sistem sayfaları). */
    private array $pagesByKind = [];

    /** @var array<int, Target> */
    private array $profiles = [];

    /**
     * @param  list<int>  $pageIds
     * @param  list<PageKind>  $kinds  Kimliği değil türü bilinen sistem sayfaları (varsayılan menüler, çerez sayfası...).
     * @param  list<int>  $profileIds
     */
    public static function load(string $locale, array $pageIds, array $kinds, array $profileIds, SiteUrlPolicy $policy): self
    {
        $targets = new self;
        $targets->loadPages($locale, $pageIds, $kinds, $policy);
        $targets->loadProfiles($locale, $profileIds, $policy);

        return $targets;
    }

    /** @return Target|null */
    public function page(int $id): ?array
    {
        return $this->pages[$id] ?? null;
    }

    /** @return Target|null */
    public function pageOfKind(PageKind $kind): ?array
    {
        return $this->pagesByKind[$kind->value] ?? null;
    }

    /** @return Target|null */
    public function profile(int $id): ?array
    {
        return $this->profiles[$id] ?? null;
    }

    /**
     * @param  list<int>  $ids
     * @param  list<PageKind>  $kinds
     */
    private function loadPages(string $locale, array $ids, array $kinds, SiteUrlPolicy $policy): void
    {
        $kindValues = array_map(fn (PageKind $kind): string => $kind->value, $kinds);

        if ($ids === [] && $kindValues === []) {
            return;
        }

        $pages = Page::query()
            ->where(fn ($query) => $query->whereIn('id', $ids)->orWhereIn('kind', $kindValues))
            ->get()
            ->keyBy(fn (Page $page): int => (int) $page->getKey());

        $titles = PageTranslation::query()->whereIn('page_id', $pages->keys())->where('locale', $locale)->published()->pluck('title', 'page_id');
        $paths = $this->routePaths($locale, (new Page)->getMorphClass(), array_values($pages->keys()->all()), $policy);

        foreach ($pages as $id => $page) {
            $title = $titles->get($id);
            $path = $paths[$id] ?? null;

            if ($title === null || $path === null) {
                continue;
            }

            $this->pages[$id] = ['title' => (string) $title, 'path' => $path, 'kind' => $page->kind->value];

            if ($page->kind->isSystem()) {
                $this->pagesByKind[$page->kind->value] = $this->pages[$id];
            }
        }
    }

    /** @param  list<int>  $ids */
    private function loadProfiles(string $locale, array $ids, SiteUrlPolicy $policy): void
    {
        if ($ids === []) {
            return;
        }

        $profiles = CatalogProfile::query()->whereIn('id', $ids)->get();
        // Bağlı plan/modüller tür başına tek sorguyla yüklenir; kullanılabilirlik denetimi profil başına sorgu çalıştırmaz.
        CatalogProfile::preloadSubjects($profiles);
        $profiles = $profiles->reject(fn (CatalogProfile $profile): bool => $profile->isUnavailable());
        $titles = CatalogProfileTranslation::query()->whereIn('profile_id', $profiles->modelKeys())->where('locale', $locale)->published()->get()
            ->mapWithKeys(fn (CatalogProfileTranslation $translation): array => [(int) $translation->profile_id => $translation->displayTitle()]);
        $paths = $this->routePaths($locale, (new CatalogProfile)->getMorphClass(), array_values($profiles->modelKeys()), $policy);

        foreach ($profiles as $profile) {
            $id = (int) $profile->getKey();

            if (isset($titles[$id], $paths[$id])) {
                $this->profiles[$id] = ['title' => $titles[$id], 'path' => $paths[$id], 'kind' => null];
            }
        }
    }

    /**
     * Güncel site yolları: içerik kimliği => dildeki kanonik yol (`SiteUrlGenerator::alternates` ile aynı biçim, tek sorguda).
     *
     * @param  list<int|string>  $ids
     * @return array<int, string>
     */
    private function routePaths(string $locale, string $morphClass, array $ids, SiteUrlPolicy $policy): array
    {
        if ($ids === []) {
            return [];
        }

        return SiteRoute::query()
            ->where('routable_type', $morphClass)
            ->whereIn('routable_id', $ids)
            ->where('locale', $locale)
            ->where('is_current', true)
            ->get(['routable_id', 'path'])
            ->mapWithKeys(fn (SiteRoute $route): array => [(int) $route->routable_id => $policy->path($locale, $route->path)])
            ->all();
    }
}
