<?php

namespace App\Site\Blog;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\Breadcrumbs;
use App\Site\Routing\SiteUrlGenerator;
use App\Support\Seo\SiteIdentity;

/**
 * Blog dizin sayfası (`blog_index` sistem sayfası): yazı, kategori, etiket ve yazar sayfalarının kökü. Kırıntı zincirinin
 * başı ve RSS bağlantısının adresi buradan türer; dizin sayfası dilde yayımda değilse bağlı sayfaların ortak kökü yoktur.
 * Sınıf durum tutmaz (her çağrıda sorgular); uzun ömürlü süreçlerde bayat veri kalmaz.
 */
final class BlogRoot
{
    public function __construct(
        private readonly Breadcrumbs $breadcrumbs,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteIdentity $identity,
    ) {}

    public function page(): ?Page
    {
        return Page::query()->where('kind', PageKind::BlogIndex->value)->first();
    }

    /** Blog dizininin dildeki site yolu; dizin dilde yayımda değilse null. */
    public function path(string $locale): ?string
    {
        $page = $this->page();

        return $page === null ? null : $this->urls->path($page, $locale);
    }

    /**
     * Ana sayfa -> (dizin sayfasının üstleri) -> blog dizini. Dizin dilde yayımda değilse yalnız ana sayfa.
     *
     * @return list<array{name: string, url: string}>
     */
    public function crumbs(string $locale): array
    {
        $page = $this->page();

        return $page === null ? [$this->breadcrumbs->home($locale)] : $this->breadcrumbs->forPage($page, $locale);
    }

    /**
     * RSS bağlantısı: dizin dilde yayımdaysa adres ve başlık; değilse null.
     *
     * @return array{url: string, title: string}|null
     */
    public function feed(string $locale): ?array
    {
        $page = $this->page();
        $translation = $page?->publishedTranslationFor($locale);
        $path = $page === null ? null : $this->urls->path($page, $locale);

        if (! $translation instanceof PageTranslation || $path === null) {
            return null;
        }

        return ['url' => $this->identity->url($path.'feed.xml'), 'title' => trim($translation->title.' - '.$this->identity->name(), ' -')];
    }
}
