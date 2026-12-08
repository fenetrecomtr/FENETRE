<?php

namespace App\Site\Rendering;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Seo\SiteIdentity;

/**
 * Ekmek kırıntısı üretir (SEO, yapısal veri ve görünür kırıntı aynı kaynaktan). Adresler mutlaktır.
 * Başlık, panelden girilen "kırıntı başlığı"dır (SEO alanı); boşsa sayfa başlığı kullanılır.
 */
final class Breadcrumbs
{
    public function __construct(
        private readonly SiteIdentity $site,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /**
     * Ana sayfa -> üst sayfalar -> sayfa. Yalnız o dilde yayımda olan basamaklar yer alır; ana sayfa tek başına kırıntı sayılmaz
     * (çağıran 2'den az öğeyi yapısal veriye yazmaz).
     *
     * @return list<array{name: string, url: string}>
     */
    public function forPage(Page $page, string $locale): array
    {
        $crumbs = [$this->home($locale)];

        foreach ($page->lineage() as $step) {
            if ($step->kind === PageKind::Home) {
                continue;
            }

            $translation = $step->publishedTranslationFor($locale);
            $url = $this->urls->url($step, $locale);

            if ($translation === null || $url === null) {
                continue;
            }

            $crumbs[] = ['name' => (string) ($step->seoFor($locale)?->breadcrumb_title ?: $translation->displayTitle()), 'url' => $url];
        }

        return $crumbs;
    }

    /**
     * Kırıntının ilk basamağı: dilin ana sayfası.
     *
     * @return array{name: string, url: string}
     */
    public function home(string $locale): array
    {
        return ['name' => __('ds.home', [], $locale), 'url' => $this->site->url($this->policy->path($locale))];
    }
}
