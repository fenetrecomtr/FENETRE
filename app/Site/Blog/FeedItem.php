<?php

namespace App\Site\Blog;

/**
 * Yazı kartını tasarım sistemi `blog-feed` section'ının beklediği dizi biçimine çevirir. Akış sayfaları ve
 * `latest_posts` bloğu aynı dönüşümü kullanır; kapak ölçüleri (genişlik/yükseklik) düzen kayması olmasın diye taşınır.
 */
final class FeedItem
{
    /**
     * @return array{title: string, href: string, excerpt: ?string, category: ?string, date: ?string, read_minutes: int, author: ?string, image: ?array{src: string, alt: string, width: ?int, height: ?int}}
     */
    public static function from(PostCard $card): array
    {
        return [
            'title' => $card->title,
            'href' => $card->path,
            'excerpt' => $card->excerpt !== '' ? $card->excerpt : null,
            'category' => $card->categoryName,
            'date' => $card->publishedAt?->toIso8601String(),
            'read_minutes' => $card->readingMinutes,
            'author' => $card->authorName,
            'image' => $card->cover === null ? null : [
                'src' => $card->cover['url'],
                'alt' => $card->cover['alt'],
                'width' => $card->cover['width'],
                'height' => $card->cover['height'],
            ],
        ];
    }

    /**
     * @param  list<PostCard>  $cards
     * @return list<array<string, mixed>>
     */
    public static function many(array $cards): array
    {
        return array_map(self::from(...), $cards);
    }
}
