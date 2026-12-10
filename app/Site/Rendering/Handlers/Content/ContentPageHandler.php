<?php

namespace App\Site\Rendering\Handlers\Content;

use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Rendering\Handlers\PageHandler;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\Sections\Content\Support\FaqSchema;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\MarkdownText;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use App\Site\Seo\Markdown\TranslationMarkdown;
use App\Support\Seo\SeoResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sayfa türüne özgü şablon seçen işleyicilerin ortak tabanı. Çekirdeğin genel `PageHandler` çıktısını (SEO girdisi,
 * ekmek kırıntısı, şema türü, blok akışı) olduğu gibi alır ve yalnız şablonu ile ek görünüm verisini değiştirir;
 * böylece panelden gelen SEO, kanonik, robots ve yapısal veri değerleri çekirdekle birebir aynı yoldan geçer.
 *
 * Sayfadaki SSS yapısal verisi (blok, sayfa gövdesi ya da panelde elle girilen) tek `FAQPage` düğümüne indirilir.
 * Öncelik, genel işleyicinin (0) önündedir; alt sınıflar birbirinden ayrık sayfa türlerine bakar.
 */
abstract class ContentPageHandler implements ProvidesMarkdown, SiteHandler
{
    /** Genel sayfa işleyicisinin (öncelik 0) önüne geçen tür işleyici önceliği. */
    private const PRIORITY = 100;

    public function __construct(
        protected readonly PageHandler $pages,
        protected readonly HeadingOutline $outline,
        protected readonly FaqSchema $faqSchema,
        protected readonly SeoResolver $seoResolver,
        protected readonly SiteUrlGenerator $urls,
        protected readonly TranslationMarkdown $translations,
    ) {}

    /** @return list<PageKind> Bu işleyicinin sayfa türleri. */
    abstract protected function kinds(): array;

    /** Blade şablonu (`site.content.*`). */
    abstract protected function view(): string;

    /** Şablon sayfa düzeyinde içindekiler kuruyorsa true: metin blokları kabını basmaz, yalnız başlıkları kaydeder. */
    protected function embedded(): bool
    {
        return false;
    }

    /**
     * Şablona eklenecek türe özgü veri.
     *
     * @return array<string, mixed>
     */
    protected function extra(Page $page, PageTranslation $translation, SiteContext $context): array
    {
        return [];
    }

    /**
     * İşleyicinin sayfa gövdesinden ürettiği ek yapısal veri düğümleri.
     *
     * @param  array<string, mixed>  $data  Şablon verisi.
     * @return list<array<string, mixed>>
     */
    protected function extraNodes(array $data): array
    {
        return [];
    }

    /**
     * Şablonun blok akışı dışında bastığı içeriğin Markdown parçaları.
     *
     * @return list<string>
     */
    protected function markdownExtra(Page $page, SiteContext $context): array
    {
        return [];
    }

    public function markdown(SiteContext $context): ?MarkdownContent
    {
        $page = $context->subject;

        if (! $page instanceof Page) {
            return null;
        }

        return $this->translations->content($this->translation($page, $context), $context)
            ->with(...$this->markdownExtra($page, $context));
    }

    public function supports(SiteContext $context): bool
    {
        return $context->subject instanceof Page && in_array($context->subject->kind, $this->kinds(), true);
    }

    public function priority(): int
    {
        return self::PRIORITY;
    }

    public function handle(SiteContext $context): SitePage
    {
        $page = $context->subject;

        if (! $page instanceof Page) {
            throw new NotFoundHttpException;
        }

        $scope = $this->outline->for($context);

        if ($this->embedded()) {
            $scope->embed();
        }

        $base = $this->pages->handle($context);
        $translation = $base->translation ?? $this->translation($page, $context);
        $data = [
            ...$base->data,
            'outline' => $scope->items(),
            'updatedAt' => $this->updatedAt($translation, $context->locale),
            ...$this->extra($page, $translation, $context),
        ];

        return new SitePage(
            view: $this->view(),
            data: $data,
            seo: $base->seo,
            schemaType: $base->schemaType,
            jsonLdNodes: $this->jsonLdNodes($base, $data),
            breadcrumbs: $base->breadcrumbs,
            lastModified: $base->lastModified,
            alternates: $base->alternates,
            status: $base->status,
            cacheable: $base->cacheable,
        );
    }

    /**
     * Sayfanın yapısal veri düğümleri; SSS düğümü varsa sayfa düğümüne bağlanmış tek düğüme indirilir.
     *
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function jsonLdNodes(SitePage $base, array $data): array
    {
        $nodes = [...$base->jsonLdNodes, ...$this->extraNodes($data)];

        if (! $this->hasFaq($nodes)) {
            return $nodes;
        }

        $pageId = $this->seoResolver->resolve($base->seo)->canonicalUrl.'#webpage';

        return $this->faqSchema->consolidate($nodes, $pageId);
    }

    /** @param  list<array<string, mixed>>  $nodes */
    private function hasFaq(array $nodes): bool
    {
        foreach ($nodes as $node) {
            if (in_array('FAQPage', (array) ($node['@type'] ?? []), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Aynı üst sayfanın altındaki, aynı türdeki diğer sayfalar (özellik ve hizmet sayfalarının "ilgili" listesi).
     *
     * @return Collection<int, Page>
     */
    protected function siblings(Page $page, PageKind $kind): Collection
    {
        return $page->parent === null
            ? new Collection
            : Page::query()
                ->where('parent_id', $page->parent->getKey())
                ->where('kind', $kind->value)
                ->whereKeyNot($page->getKey())
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->toBase();
    }

    /** Dildeki içerik satırı: yayımda olan; önizlemede taslak da (çekirdek işleyici bulunamazsa zaten 404 vermiştir). */
    private function translation(Page $page, SiteContext $context): PageTranslation
    {
        $translation = $page->visibleTranslationFor($context->locale, $context->preview);

        if (! $translation instanceof PageTranslation) {
            throw new NotFoundHttpException;
        }

        return $translation;
    }

    /**
     * Panelde girilen "içerik güncelleme" tarihi (`content_updated_at`); girilmediyse null (tarih gösterilmez).
     *
     * @return array{iso: string, label: string}|null
     */
    private function updatedAt(PageTranslation $translation, string $locale): ?array
    {
        if ($translation->content_updated_at === null) {
            return null;
        }

        $moment = CarbonImmutable::instance($translation->content_updated_at)->settings(['locale' => $locale]);

        return ['iso' => $moment->toDateString(), 'label' => $moment->isoFormat('LL')];
    }

    /**
     * Bağlantı kartlarının Markdown karşılığı; bağlantı yoksa boş.
     *
     * @param  list<array{title: string, summary: string, href: string}>  $links
     */
    protected function linksMarkdown(string $headingKey, array $links, string $locale): string
    {
        return $links === [] ? '' : MarkdownText::join([
            MarkdownText::heading(2, (string) __($headingKey, [], $locale)),
            MarkdownText::list(array_map(fn (array $link): string => MarkdownText::join([MarkdownText::link($link['title'], $link['href']), $link['summary']], ': '), $links)),
        ]);
    }

    /**
     * Sayfaları dilde yayımda olanlarına göre bağlantı kartı verisine çevirir (yayımda olmayan atlanır).
     *
     * @param  iterable<Page>  $pages
     * @return list<array{title: string, summary: string, href: string}>
     */
    protected function links(iterable $pages, string $locale): array
    {
        return array_values(Collection::make($pages)
            ->map(function (Page $page) use ($locale): ?array {
                $translation = $page->publishedTranslationFor($locale);
                $href = $this->urls->path($page, $locale);

                return ! $translation instanceof PageTranslation || $href === null
                    ? null
                    : ['title' => $translation->displayTitle(), 'summary' => (string) $translation->summary, 'href' => $href];
            })
            ->filter()
            ->all());
    }
}
