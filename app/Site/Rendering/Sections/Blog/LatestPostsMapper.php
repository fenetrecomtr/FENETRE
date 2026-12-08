<?php

namespace App\Site\Rendering\Sections\Blog;

use App\Site\Blog\BlogRoot;
use App\Site\Blog\FeedItem;
use App\Site\Blog\PostCard;
use App\Site\Blog\PostQuery;
use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;

/**
 * `latest_posts` bloğu: dilde yayımdaki en yeni yazılar (isteğe bağlı kategori/etiket süzgeciyle) tasarım sistemi
 * `blog-feed` section'ı olarak. Öne çıkarılmış bir yazı varsa solda büyük kart olur, diğerleri tarihli dizinde sıralanır.
 * Süzgece uyan yazı yoksa blok hiçbir şey basmaz. Başlık blok verisinden gelir; boşsa çeviri dosyasındaki varsayılan kullanılır.
 */
final class LatestPostsMapper implements SectionMapper
{
    public function __construct(
        private readonly PostQuery $posts,
        private readonly BlogRoot $root,
    ) {}

    public function key(): string
    {
        return 'latest_posts';
    }

    public function render(array $data, SiteContext $context): string
    {
        $locale = $context->locale;
        $cards = $this->posts->latest($data, $locale);

        if ($cards === []) {
            return '';
        }

        $featured = collect($cards)->first(fn (PostCard $card): bool => $card->featured);
        $rest = array_values(array_filter($cards, fn (PostCard $card): bool => $card !== $featured));
        $path = $this->root->path($locale);

        return view('site.blog.sections.latest-posts', [
            'title' => filled($data['title'] ?? null) ? (string) $data['title'] : __('site_blog.latest_posts.title', [], $locale),
            'featured' => $featured === null ? null : FeedItem::from($featured),
            'posts' => FeedItem::many($rest),
            'link' => $path === null ? null : ['label' => __('site_blog.latest_posts.all', [], $locale), 'href' => $path],
        ])->render();
    }
}
