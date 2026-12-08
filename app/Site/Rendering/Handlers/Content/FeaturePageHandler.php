<?php

namespace App\Site\Rendering\Handlers\Content;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\SiteContext;
use Illuminate\Support\Collection;

/**
 * Ürün özellik sayfası (ebeveyni ürün merkezi olan sayfa): başlığın üstünde ürün adı ve sayfa sonunda aynı ürünün
 * diğer özellik sayfaları. Yalnız dilde yayımda olan kardeşler listelenir.
 */
final class FeaturePageHandler extends ContentPageHandler
{
    protected function kinds(): array
    {
        return [PageKind::Feature];
    }

    protected function view(): string
    {
        return 'site.content.feature';
    }

    protected function extra(Page $page, PageTranslation $translation, SiteContext $context): array
    {
        return [
            'parentTitle' => $page->parent?->publishedTranslationFor($context->locale)?->displayTitle(),
            'related' => $this->links($this->siblings($page), $context->locale),
        ];
    }

    protected function markdownExtra(Page $page, SiteContext $context): array
    {
        return [$this->linksMarkdown('site_sections_content.related_features', $this->links($this->siblings($page), $context->locale), $context->locale)];
    }

    /** @return Collection<int, Page> Aynı ürünün diğer özellik sayfaları. */
    private function siblings(Page $page): Collection
    {
        return $page->parent === null
            ? new Collection
            : Page::query()
                ->where('parent_id', $page->parent->getKey())
                ->where('kind', PageKind::Feature->value)
                ->whereKeyNot($page->getKey())
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->toBase();
    }
}
