<?php

namespace App\Site\Rendering\Handlers\Blog;

use App\Models\Cms\Author;
use App\Models\Cms\PostCategory;
use App\Models\Cms\Tag;
use App\Site\Blog\BlogJsonLd;
use App\Site\Blog\BlogRoot;
use App\Site\Blog\ListingFactory;
use App\Site\Blog\ListingView;
use App\Site\Blog\PostCard;
use App\Site\Blog\PostFilter;
use App\Site\Blog\PostMarkdown;
use App\Site\Blog\PostQuery;
use App\Site\Blog\TermSeo;
use App\Site\Rendering\Handlers\PaginatesList;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\ContentSeo;
use App\Site\Seo\Markdown\MarkdownContent;
use App\Site\Seo\Markdown\ProvidesMarkdown;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SiteIdentity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Kategori, etiket ve yazar sayfaları: aynı yazı akışı, ayrı başlık, açıklama ve yapısal veri.
 *
 *  - Kategori: açıklama panelden; kategori çipleri görünür.
 *  - Etiket: yazı sayısı `SiteSettings::tag_min_posts_for_index` değerinin altındaysa `noindex` (ince içerik).
 *  - Yazar: ad, unvan ve tanıtım; yapısal veri `ProfilePage` + `Person`.
 * Yazısı olmayan sayfa 200 verir ama `noindex` olur; son sayfayı aşan numara 404'tür. Açıklama panelde girilmemişse
 * çeviri dosyasındaki özet cümlesi (ad + yazı sayısı) kullanılır.
 */
final class BlogTermHandler implements PaginatesList, ProvidesMarkdown, SiteHandler
{
    public function __construct(
        private readonly ListingFactory $listings,
        private readonly ListingView $view,
        private readonly ContentSeo $seo,
        private readonly TermSeo $termSeo,
        private readonly BlogRoot $root,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteSettings $settings,
        private readonly SiteIdentity $identity,
        private readonly BlogJsonLd $jsonLd,
        private readonly PostQuery $posts,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $context->subject instanceof PostCategory || $context->subject instanceof Tag || $context->subject instanceof Author;
    }

    public function priority(): int
    {
        return 100;
    }

    public function handle(SiteContext $context): SitePage
    {
        $term = $context->subject;
        $locale = $context->locale;
        $path = $term === null ? null : $this->urls->path($term, $locale);

        if ($term === null || $path === null || ! $this->isAvailable($term)) {
            throw new NotFoundHttpException;
        }

        $name = $this->name($term, $locale);
        $listing = $this->listings->build($context, $path, $this->filter($term));
        $description = $this->description($term, $locale, $name, $listing->total);
        $input = $this->termSeo->input(
            $context,
            $term,
            $path,
            type: $term instanceof PostCategory ? 'category' : 'page',
            variables: ['excerpt' => $description, 'title' => $name, ...($term instanceof PostCategory ? ['category' => $name] : [])],
            breadcrumbs: [...$this->root->crumbs($locale), ['name' => $name, 'url' => $this->identity->url($path)]],
            thin: $listing->total < $this->minimumPosts($term),
            thinLocales: $this->thinLocales($term),
        );
        $pageUrl = $this->jsonLd->pageUrl($input);
        $nodes = array_filter([
            $this->jsonLd->itemList($pageUrl, $listing->items),
            $term instanceof Author ? $this->jsonLd->person($term, $locale, $pageUrl, $description) : null,
        ]);

        return new SitePage(
            view: 'site.blog.listing',
            data: $this->view->data(
                $locale,
                $listing,
                ['title' => $name, 'description' => $description, 'eyebrow' => $this->eyebrow($term, $locale), 'note' => null, 'avatar' => $term instanceof Author ? $name : null],
                rootPath: $term instanceof PostCategory ? $this->root->path($locale) : null,
                currentCategory: $term instanceof PostCategory ? $term->getKey() : null,
            ),
            seo: $input,
            schemaType: $this->seo->schemaType($term, $locale, $term instanceof Author ? 'ProfilePage' : 'CollectionPage'),
            jsonLdNodes: $this->seo->jsonLd($term, $locale, array_values($nodes)),
            breadcrumbs: [],
            lastModified: $listing->lastModified(),
            alternates: $this->urls->alternates($term),
        );
    }

    /** İnce (dizine kapalı) sınıflandırma sayfasının ikizi yoktur. */
    public function markdown(SiteContext $context): ?MarkdownContent
    {
        $term = $context->subject;
        $locale = $context->locale;

        if ($term === null || ! $this->isAvailable($term)) {
            return null;
        }

        $listing = $this->posts->listing($locale, 1, PostMarkdown::LIMIT, $this->filter($term));

        if ($listing->total < $this->minimumPosts($term)) {
            return null;
        }

        $name = $this->name($term, $locale);

        return MarkdownContent::page($name, $this->description($term, $locale, $name, $listing->total), [PostMarkdown::feed($listing->items, $locale)], null)
            ->modifiedAtLeast(...array_map(fn (PostCard $card): ?CarbonInterface => $card->modifiedAt, $listing->items));
    }

    /** Silinmiş, pasif ya da bu dilde adı olmayan sınıflandırma kaydı gösterilmez. */
    private function isAvailable(Model $term): bool
    {
        return match (true) {
            $term instanceof PostCategory => $term->is_active && ! $term->trashed(),
            $term instanceof Author => $term->is_active && ! $term->trashed(),
            default => true,
        };
    }

    private function filter(Model $term): PostFilter
    {
        return match (true) {
            $term instanceof PostCategory => PostFilter::category($term->getKey()),
            $term instanceof Tag => PostFilter::tag($term->getKey()),
            $term instanceof Author => PostFilter::author($term->getKey()),
            default => new PostFilter,
        };
    }

    private function name(Model $term, string $locale): string
    {
        $name = match (true) {
            $term instanceof Author => $term->name,
            $term instanceof PostCategory, $term instanceof Tag => (string) $term->getTranslation('name', $locale, false),
            default => '',
        };

        if ($name === '') {
            throw new NotFoundHttpException;
        }

        return $name;
    }

    /** Başlığın üstündeki küçük etiket: kategori/etiket türü; yazarda unvan (yoksa "Yazar"). */
    private function eyebrow(Model $term, string $locale): ?string
    {
        return match (true) {
            $term instanceof PostCategory => Lang::string('site_blog.term.category', [], $locale),
            $term instanceof Tag => Lang::string('site_blog.term.tag', [], $locale),
            $term instanceof Author => ((string) $term->getTranslation('job_title', $locale, false)) ?: Lang::string('site_blog.term.author', [], $locale),
            default => null,
        };
    }

    /** Sayfa açıklaması: panelde girilen metin (kategori açıklaması, yazar tanıtımı); yoksa ad + yazı sayısı özeti. */
    private function description(Model $term, string $locale, string $name, int $total): string
    {
        $own = match (true) {
            $term instanceof PostCategory => (string) $term->getTranslation('description', $locale, false),
            $term instanceof Author => (string) $term->getTranslation('bio', $locale, false),
            default => '',
        };

        if ($own !== '') {
            return $own;
        }

        $key = match (true) {
            $term instanceof PostCategory => 'category_description',
            $term instanceof Tag => 'tag_description',
            default => 'author_description',
        };

        return trans_choice("site_blog.term.{$key}", $total, ['name' => $name, 'count' => $total], $locale);
    }

    /**
     * Yazı sayısı dizinlenme eşiğinin altında kalan dil sürümleri (hreflang kümesinden düşer).
     *
     * @return list<string>
     */
    private function thinLocales(Model $term): array
    {
        $filter = $this->filter($term);

        return array_values(array_filter(
            array_keys($this->urls->alternates($term)),
            fn (string $locale): bool => $this->posts->count($locale, $filter) < $this->minimumPosts($term),
        ));
    }

    /** Dizinlenmek için gereken en az yazı sayısı: etiketlerde ayardaki eşik, diğerlerinde en az bir yazı. */
    private function minimumPosts(Model $term): int
    {
        return $term instanceof Tag ? max(1, $this->settings->tag_min_posts_for_index) : 1;
    }
}
