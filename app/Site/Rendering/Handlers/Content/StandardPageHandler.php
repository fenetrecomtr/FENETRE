<?php

namespace App\Site\Rendering\Handlers\Content;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\SiteContext;

/**
 * Serbest (sistem anahtarı olmayan) sayfa: gövdenin ardından, varsa alt sayfaların bağlantı kartları.
 * Yalnız dilde yayımda olan alt sayfalar listelenir.
 */
final class StandardPageHandler extends ContentPageHandler
{
    protected function kinds(): array
    {
        return [PageKind::Standard];
    }

    protected function view(): string
    {
        return 'site.content.standard';
    }

    protected function extra(Page $page, PageTranslation $translation, SiteContext $context): array
    {
        return ['children' => $this->links($page->children, $context->locale)];
    }

    protected function markdownExtra(Page $page, SiteContext $context): array
    {
        return [$this->linksMarkdown('site_sections_content.subpages', $this->links($page->children, $context->locale), $context->locale)];
    }
}
