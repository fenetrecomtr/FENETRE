<?php

namespace App\Site\Rendering\Handlers\Blog;

use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Site\Blocks\BlockRegistry;
use App\Site\Blocks\BlockWindow;
use App\Site\Blog\BlogJsonLd;
use App\Site\Blog\BlogRoot;
use App\Site\Blog\CoverImages;
use App\Site\Blog\PostQuery;
use App\Site\Blog\ShareLinks;
use App\Site\Catalog\RoutePaths;
use App\Site\Rendering\BlockRenderer;
use App\Site\Rendering\Handlers\SiteHandler;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Seo\ContentSeo;
use App\Support\Seo\SiteIdentity;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Blog yazısı sayfası: başlık bloğu (kategori rozeti, tarih, güncelleme, okuma süresi, yazar), kapak görseli, gövde,
 * içindekiler özeti, etiketler, paylaşım bağlantıları, önceki/sonraki yazı, ilgili yazılar ve yazar kutusu.
 *
 * Dilde yayımlanmamış yazı 404'tür (yedek dile düşülmez); önizlemede (imzalı bağlantı) taslak gösterilir ve indekslenmez.
 * SEO panelden gelir (`ContentSeo`, Open Graph türü varsayılan `article`); yapısal veri `BlogPosting` + kırıntıdır.
 */
final class PostHandler implements SiteHandler
{
    /** Sayfa sonunda gösterilen ilgili yazı sayısı. */
    private const RELATED_LIMIT = 3;

    /** İçindekiler özetinin gösterilmesi için gereken en az başlık sayısı (azında liste gürültüdür) ve en çok madde sayısı. */
    private const TOC_MIN_ITEMS = 3;

    private const TOC_MAX_ITEMS = 24;

    public function __construct(
        private readonly PostQuery $posts,
        private readonly CoverImages $covers,
        private readonly HeadingOutline $outline,
        private readonly ShareLinks $shares,
        private readonly BlockRenderer $renderer,
        private readonly BlockRegistry $blocks,
        private readonly ContentSeo $seo,
        private readonly BlogJsonLd $jsonLd,
        private readonly BlogRoot $root,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
        private readonly SiteIdentity $identity,
        private readonly RoutePaths $routes,
        private readonly BlockWindow $window,
    ) {}

    public function supports(SiteContext $context): bool
    {
        return $context->subject instanceof Post;
    }

    public function priority(): int
    {
        return 100;
    }

    public function handle(SiteContext $context): SitePage
    {
        $post = $context->subject;

        if (! $post instanceof Post) {
            throw new NotFoundHttpException;
        }

        $locale = $context->locale;
        $translation = $context->preview ? $post->translationFor($locale) : $post->publishedTranslationFor($locale);

        if (! $translation instanceof PostTranslation) {
            throw new NotFoundHttpException;
        }

        $post->loadMissing(['category', 'author', 'tags']);
        $translation->setRelation('post', $post);

        $cover = $this->covers->for(new Collection([$translation]), $locale, $context->preview)[$translation->getKey()] ?? null;
        $visible = $this->window->forContext($translation->blocks, $context);
        $blocks = $cover === null ? $visible : $this->covers->withoutCover($visible);

        // Yazı sayfası içindekiler özetini kendisi kurar: metin blokları kendi içindekilerini basmaz, yalnız başlıklara
        // sunucuda kimlik verip dökümü kaydeder (`HeadingOutline`).
        $scope = $this->outline->for($context);
        $scope->embed();
        $body = $this->renderer->render($blocks, $context)->toHtml();
        $toc = count($scope->items()) >= self::TOC_MIN_ITEMS ? array_slice($scope->items(), 0, self::TOC_MAX_ITEMS) : [];

        $category = $this->category($post, $locale);
        $author = $this->author($post, $locale);
        $tags = $this->tags($post, $locale);
        $postUrl = $this->urls->url($post, $locale) ?? $this->identity->url($this->policy->path($locale));

        $input = $this->seo->input(
            $context,
            $post,
            $translation,
            type: 'post',
            variables: $this->variables($translation, $category['name'] ?? null, $author['name'] ?? null),
            breadcrumbs: $this->crumbs($post, $translation, $category, $postUrl, $locale),
            image: $cover['url'] ?? null,
            imageAlt: $cover['alt'] ?? null,
            ogType: 'article',
        );
        $pageUrl = $this->jsonLd->pageUrl($input);
        $adjacent = $this->posts->adjacent($translation, $locale);
        $article = $this->jsonLd->article(
            $pageUrl,
            $translation,
            $locale,
            $cover['url'] ?? null,
            $author === null ? null : ['name' => $author['name'], 'url' => $author['path'] === null ? null : $this->identity->url($author['path'])],
            $category['name'] ?? null,
            array_column($tags, 'label'),
        );

        return new SitePage(
            view: 'site.blog.post',
            data: [
                'title' => $translation->title,
                'excerpt' => (string) $translation->excerpt,
                'category' => $category,
                'author' => $author,
                'tags' => $tags,
                'cover' => $cover,
                'body' => $body,
                'toc' => $toc,
                'publishedAt' => $translation->published_at ?? $translation->created_at,
                'modifiedAt' => $translation->content_updated_at ?? $translation->updated_at,
                'readingMinutes' => (int) $translation->reading_minutes,
                'share' => $this->shares->for($pageUrl, $translation->title, $locale),
                'previous' => $adjacent['previous'],
                'next' => $adjacent['next'],
                'related' => $this->posts->related($translation, $locale, self::RELATED_LIMIT),
                'feed' => $this->root->feed($locale),
            ],
            seo: $input,
            schemaType: $this->seo->schemaType($post, $locale, 'WebPage'),
            jsonLdNodes: $this->seo->jsonLd($post, $locale, [$article, ...$this->blocks->jsonLd($blocks, $context)]),
            lastModified: $translation->content_updated_at ?? $translation->updated_at,
            alternates: $this->urls->alternates($post),
            cacheable: ! $context->preview,
        );
    }

    /**
     * Etkin ve bu dilde yayımda olan kategori.
     *
     * @return array{name: string, path: ?string}|null
     */
    private function category(Post $post, string $locale): ?array
    {
        $category = $post->category;
        $name = $category === null || ! $category->is_active ? '' : (string) $category->getTranslation('name', $locale, false);

        return $name === '' ? null : ['name' => $name, 'path' => $this->urls->path($category, $locale)];
    }

    /**
     * Etkin yazar ve yazar sayfası (yazar sayfası yoksa yol null).
     *
     * @return array{name: string, path: ?string, job_title: string, bio: string}|null
     */
    private function author(Post $post, string $locale): ?array
    {
        $author = $post->author;

        if ($author === null || ! $author->is_active) {
            return null;
        }

        return [
            'name' => $author->name,
            'path' => $this->urls->path($author, $locale),
            'job_title' => (string) $author->getTranslation('job_title', $locale, false),
            'bio' => (string) $author->getTranslation('bio', $locale, false),
        ];
    }

    /**
     * Bu dilde adı ve sayfası olan etiketler.
     *
     * @return list<array{label: string, href: string}>
     */
    private function tags(Post $post, string $locale): array
    {
        $paths = $this->routes->for('cms_tag', $post->tags->modelKeys(), $locale);
        $tags = [];

        foreach ($post->tags as $tag) {
            $name = (string) $tag->getTranslation('name', $locale, false);

            if ($name !== '' && isset($paths[$tag->getKey()])) {
                $tags[] = ['label' => $name, 'href' => $paths[$tag->getKey()]];
            }
        }

        return $tags;
    }

    /**
     * SEO şablon değişkenleri (`%category%`, `%author%`, `%date%`...).
     *
     * @return array<string, string>
     */
    private function variables(PostTranslation $translation, ?string $category, ?string $author): array
    {
        $published = $translation->published_at ?? $translation->created_at;
        $modified = $translation->content_updated_at ?? $translation->updated_at;

        return [
            'excerpt' => (string) $translation->excerpt,
            'category' => (string) $category,
            'author' => (string) $author,
            'date' => $published->isoFormat('LL'),
            'modified' => $modified->isoFormat('LL'),
        ];
    }

    /**
     * Ana sayfa -> blog -> (kategori) -> yazı.
     *
     * @param  array{name: string, path: ?string}|null  $category
     * @return list<array{name: string, url: string}>
     */
    private function crumbs(Post $post, PostTranslation $translation, ?array $category, string $postUrl, string $locale): array
    {
        $crumbs = $this->root->crumbs($locale);

        if ($category !== null && $category['path'] !== null) {
            $crumbs[] = ['name' => $category['name'], 'url' => $this->identity->url($category['path'])];
        }

        $crumbs[] = ['name' => (string) ($post->seoFor($locale)?->breadcrumb_title ?: $translation->title), 'url' => $postUrl];

        return $crumbs;
    }
}
