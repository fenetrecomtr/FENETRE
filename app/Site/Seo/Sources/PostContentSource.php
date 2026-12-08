<?php

namespace App\Site\Seo\Sources;

use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Seo\Markdown\MarkdownTwin;
use App\Support\Seo\Data\LlmsItem;
use App\Support\Seo\Geo\Sources\ContentSource;
use App\Support\Seo\SiteIdentity;

/** llms dosyalarının "blog" bölümü: dilde yayımlı en son yazılar. */
final class PostContentSource implements ContentSource
{
    /** Bölümde listelenen en çok yazı. */
    private const LIMIT = 20;

    public function __construct(
        private readonly SiteUrlGenerator $urls,
        private readonly MarkdownTwin $twin,
    ) {}

    public function key(): string
    {
        return 'posts';
    }

    public function label(string $locale): string
    {
        return __('site_search.llms.posts', [], $locale);
    }

    public function items(string $locale, SiteIdentity $site): iterable
    {
        $translations = PostTranslation::query()
            ->published()
            ->where('locale', $locale)
            ->with('post')
            ->orderByDesc('published_at')
            ->get();
        $count = 0;

        foreach ($translations as $translation) {
            $post = $translation->post;
            $url = $post instanceof Post && ! $post->isUnavailable() ? $this->urls->url($post, $locale) : null;

            if ($url === null || $post->seoFor($locale)?->robots_index === false) {
                continue;
            }

            yield new LlmsItem(
                title: $translation->title,
                url: $url,
                summary: (string) $translation->excerpt,
                markdown: trim((string) $this->twin->forContent($post, $locale)?->body),
                updatedAt: $translation->content_updated_at ?? $translation->updated_at,
                markdownUrl: $this->urls->markdownUrl($post, $locale),
            );

            if (++$count === self::LIMIT) {
                return;
            }
        }
    }
}
