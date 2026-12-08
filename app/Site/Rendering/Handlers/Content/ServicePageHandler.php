<?php

namespace App\Site\Rendering\Handlers\Content;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\SiteContext;
use Illuminate\Support\Collection;

/**
 * Hizmet sayfası: başlığın üstünde üst hizmetin adı, gövdenin ardından alt hizmetlerin bağlantı kartları ve aynı
 * üst hizmetin diğer hizmetleri. Yalnız dilde yayımda olan sayfalar listelenir.
 */
final class ServicePageHandler extends ContentPageHandler
{
    protected function kinds(): array
    {
        return [PageKind::Service];
    }

    protected function view(): string
    {
        return 'site.content.service';
    }

    protected function extra(Page $page, PageTranslation $translation, SiteContext $context): array
    {
        return [
            'parentTitle' => $page->parent?->publishedTranslationFor($context->locale)?->displayTitle(),
            'children' => $this->links($page->children, $context->locale),
            'related' => $this->links($this->siblings($page), $context->locale),
        ];
    }

    protected function markdownExtra(Page $page, SiteContext $context): array
    {
        return [
            $this->linksMarkdown('site_sections_content.subservices', $this->links($page->children, $context->locale), $context->locale),
            $this->linksMarkdown('site_sections_content.related_services', $this->links($this->siblings($page), $context->locale), $context->locale),
        ];
    }

    /** @return Collection<int, Page> Aynı üst hizmetin diğer hizmet sayfaları. */
    private function siblings(Page $page): Collection
    {
        return $page->parent === null
            ? new Collection
            : Page::query()
                ->where('parent_id', $page->parent->getKey())
                ->where('kind', PageKind::Service->value)
                ->whereKeyNot($page->getKey())
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->toBase();
    }
}
