<?php

namespace App\Site\Rendering\Handlers\Content;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\Handlers\PageHandler;
use App\Site\Rendering\Sections\Content\Support\FaqSchema;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\Sections\Content\Support\LegalEntityRows;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\Markdown\MarkdownText;
use App\Site\Seo\Markdown\TranslationMarkdown;
use App\Support\Seo\SeoResolver;

/**
 * Hakkımızda sayfası: blok akışının ardından, panelde tanımlı şirket bilgileri (künye satırları). Tanımlı olmayan
 * alan basılmaz; hiçbiri tanımlı değilse bölüm hiç görünmez.
 */
final class AboutPageHandler extends ContentPageHandler
{
    public function __construct(
        PageHandler $pages,
        HeadingOutline $outline,
        FaqSchema $faqSchema,
        SeoResolver $seoResolver,
        SiteUrlGenerator $urls,
        TranslationMarkdown $translations,
        private readonly LegalEntityRows $entity,
    ) {
        parent::__construct($pages, $outline, $faqSchema, $seoResolver, $urls, $translations);
    }

    protected function kinds(): array
    {
        return [PageKind::About];
    }

    protected function view(): string
    {
        return 'site.content.about';
    }

    protected function extra(Page $page, PageTranslation $translation, SiteContext $context): array
    {
        return ['entityRows' => $this->entity->rows($context->locale)];
    }

    protected function markdownExtra(Page $page, SiteContext $context): array
    {
        $rows = $this->entity->rows($context->locale);

        return $rows === [] ? [] : [
            MarkdownText::heading(2, (string) __('site_sections_content.about_entity', [], $context->locale)),
            MarkdownText::list(array_map(fn (array $row): string => $row['label'].': '.MarkdownText::link($row['value'], $row['href']), $rows)),
        ];
    }
}
