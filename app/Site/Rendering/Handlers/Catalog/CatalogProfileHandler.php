<?php

namespace App\Site\Rendering\Handlers\Catalog;

use App\Models\Cms\CatalogProfile;
use App\Models\Cms\CatalogProfileTranslation;
use App\Models\Cms\Page;
use App\Site\Blocks\BlockRegistry;
use App\Site\Catalog\CatalogMarkdown;
use App\Site\Catalog\CatalogPageBuilder;
use App\Site\Catalog\CatalogProfilePresenter;
use App\Site\Rendering\BlockRenderer;
use App\Site\Rendering\Breadcrumbs;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\ContentSeo;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Plan ve modül profil sayfası (`CatalogProfile`): profil metni ve blokları + katalog fiyatı, dahil modüller/planlar, çağrı
 * düğmesi ve Product/Offer yapısal verisi. Profil dilde yayımda değilse ya da bağlı plan/modül pasif/silinmişse 404 verir.
 * SEO alanlarının tamamı profilin panel SEO satırından gelir (`ContentSeo`); sabit SEO değeri yazılmaz.
 */
final class CatalogProfileHandler implements ProvidesMarkdown, SiteHandler
{
    public function __construct(
        private readonly CatalogPageBuilder $pages,
        private readonly CatalogProfilePresenter $presenter,
        private readonly BlockRenderer $renderer,
        private readonly BlockRegistry $blocks,
        private readonly Breadcrumbs $breadcrumbs,
        private readonly ContentSeo $seo,
        private readonly SiteUrlGenerator $urls,
        private readonly CatalogMarkdown $catalogMarkdown,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $context->subject instanceof CatalogProfile;
    }

    public function priority(): int
    {
        return 100;
    }

    public function handle(SiteContext $context): SitePage
    {
        $profile = $context->subject;

        if (! $profile instanceof CatalogProfile) {
            throw new NotFoundHttpException;
        }

        $locale = $context->locale;
        $translation = $this->translation($profile, $context);
        $url = $this->urls->url($profile, $locale) ?? '';
        $view = $this->presenter->present($context, $profile, $translation, $url) ?? throw new NotFoundHttpException;
        $blocks = $this->pages->visibleBlocks($translation->blocks, $context);
        $hasEntryBlock = $this->pages->hasEntryBlock($blocks);
        $rest = $hasEntryBlock ? array_slice($blocks, 1) : $blocks;
        // Giriş bloğu varsa kısa açıklamayı hero alt başlığı verir; özet ancak alt başlık yoksa gövdede yazılır.
        $lead = $hasEntryBlock && blank($blocks[0]['data']['subtitle'] ?? null) ? $view->data['summary'] : null;
        $hasOverview = $lead !== null || $view->data['features'] !== []
            || ($view->data['plan']->modules ?? []) !== [] || $view->data['plans'] !== [];

        return new SitePage(
            view: 'site.catalog.pages.profile',
            data: [
                ...$view->data,
                'hasEntryBlock' => $hasEntryBlock,
                'entry' => $hasEntryBlock ? $this->renderer->render([$blocks[0]], $context) : null,
                'lead' => $lead,
                'body' => $this->renderer->render($hasOverview ? $this->tighten($rest) : $rest, $context),
            ],
            seo: $this->seo->input(
                $context,
                $profile,
                $translation,
                type: $profile->profilable_type->value,
                variables: $view->seoVariables,
                breadcrumbs: $this->crumbs($profile, $translation, $context),
            ),
            schemaType: $this->seo->schemaType($profile, $locale, 'WebPage'),
            jsonLdNodes: $this->seo->jsonLd($profile, $locale, [$view->node, ...$this->blocks->jsonLd($blocks, $context)]),
            lastModified: $translation->content_updated_at ?? $translation->updated_at,
            alternates: $this->urls->alternates($profile),
            cacheable: ! $context->preview,
        );
    }

    public function markdown(SiteContext $context): ?MarkdownContent
    {
        $profile = $context->subject;

        if (! $profile instanceof CatalogProfile) {
            return null;
        }

        $translation = $this->translation($profile, $context);
        $view = $this->presenter->present($context, $profile, $translation, $this->urls->url($profile, $context->locale) ?? '');

        if ($view === null) {
            return null;
        }

        return MarkdownContent::page(
            $translation->displayTitle(),
            (string) $translation->tagline,
            [
                (string) $translation->summary,
                $this->catalogMarkdown->profile($view->data, $context->locale),
                $this->blocks->markdown($translation->blocks ?? [], $context),
            ],
            $translation->content_updated_at ?? $translation->updated_at,
        );
    }

    /**
     * Özet bölümünün hemen altındaki ilk blok varsayılan boşlukta kalmışsa sıkı boşlukla çizilir: iki dikey boşluk üst üste binmez.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    private function tighten(array $blocks): array
    {
        if ($blocks !== [] && ($blocks[0]['data']['spacing'] ?? 'md') === 'md') {
            $blocks[0]['data']['spacing'] = 'sm';
        }

        return $blocks;
    }

    /** Dildeki içerik satırı: yayımda olan (bağlı katalog kaydı etkinse); önizlemede taslak da. Yoksa 404. */
    private function translation(CatalogProfile $profile, SiteContext $context): CatalogProfileTranslation
    {
        $translation = $context->preview ? $profile->translationFor($context->locale) : $profile->publishedTranslationFor($context->locale);

        if (! $translation instanceof CatalogProfileTranslation) {
            throw new NotFoundHttpException;
        }

        return $translation;
    }

    /**
     * Ana sayfa > dizin sayfası (fiyatlar ya da modüller) > profil. Dizin sayfası dilde yayımda değilse o basamak atlanır.
     *
     * @return list<array{name: string, url: string}>
     */
    private function crumbs(CatalogProfile $profile, CatalogProfileTranslation $translation, SiteContext $context): array
    {
        $index = Page::query()->where('kind', $profile->profilable_type->indexPageKind()->value)->first();
        $crumbs = $index === null ? [$this->breadcrumbs->home($context->locale)] : $this->breadcrumbs->forPage($index, $context->locale);
        $url = $this->urls->url($profile, $context->locale);

        if ($url !== null) {
            $crumbs[] = ['name' => (string) ($profile->seoFor($context->locale)?->breadcrumb_title ?: $translation->headline), 'url' => $url];
        }

        return $crumbs;
    }
}
