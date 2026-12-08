<?php

namespace App\Site\Rendering\Handlers\Content;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\Handlers\PageHandler;
use App\Site\Rendering\Sections\Content\Support\FaqCatalog;
use App\Site\Rendering\Sections\Content\Support\FaqSchema;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\Markdown\FaqMarkdown;
use App\Site\Seo\Markdown\TranslationMarkdown;
use App\Support\Seo\SeoResolver;
use Illuminate\Support\Facades\Route;

/**
 * SSS sayfası: panelde etkin tüm SSS grupları (grup başına bir bölüm, `#faq-{grup anahtarı}` çapası), gruplara
 * atlayan çapa listesi ve site aramasına giden arama kutusu. Sayfanın yapısal verisi, gösterilen tüm sorulardan
 * tek `FAQPage` düğümü olarak kurulur; sayfaya ayrıca SSS bloğu eklenmiş ya da panelde elle JSON-LD girilmişse
 * hepsi aynı düğümde birleşir (çakışma ve yinelenme olmaz).
 */
final class FaqPageHandler extends ContentPageHandler
{
    public function __construct(
        PageHandler $pages,
        HeadingOutline $outline,
        FaqSchema $faqSchema,
        SeoResolver $seoResolver,
        SiteUrlGenerator $urls,
        TranslationMarkdown $translations,
        private readonly FaqCatalog $catalog,
    ) {
        parent::__construct($pages, $outline, $faqSchema, $seoResolver, $urls, $translations);
    }

    protected function kinds(): array
    {
        return [PageKind::Faq];
    }

    protected function view(): string
    {
        return 'site.content.faq';
    }

    protected function extra(Page $page, PageTranslation $translation, SiteContext $context): array
    {
        return [
            'groups' => $this->catalog->groups($context),
            'searchUrl' => Route::has('site.search') ? $this->urls->route('site.search', $context->locale) : null,
        ];
    }

    protected function markdownExtra(Page $page, SiteContext $context): array
    {
        return array_map(fn (array $group): string => FaqMarkdown::group($group['name'], '', $group['items']), $this->catalog->groups($context));
    }

    protected function extraNodes(array $data): array
    {
        $items = [];

        foreach ($data['groups'] as $group) {
            array_push($items, ...$group['items']);
        }

        $node = $this->faqSchema->node($items);

        return $node === null ? [] : [$node];
    }
}
