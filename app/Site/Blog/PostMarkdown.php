<?php

namespace App\Site\Blog;

use App\Site\Seo\Markdown\MarkdownText;

/** Yazı kartlarının Markdown listesi: bağlantılı başlık, yayın tarihi, kategori ve özet. */
final class PostMarkdown
{
    /** Liste sayfasının ikizinde sayfalama yoktur: en yeni bu kadar yazı tek listede verilir. */
    public const LIMIT = 100;

    /** @param  list<PostCard>  $cards  Liste sayfasının yazıları; boşsa sayfanın boş durum metni yazılır. */
    public static function feed(array $cards, string $locale): string
    {
        if ($cards === []) {
            return MarkdownText::join([(string) __('site_blog.empty.title', [], $locale), (string) __('site_blog.empty.text', [], $locale)]);
        }

        return MarkdownText::join([MarkdownText::heading(2, (string) __('site_blog.feed.title', [], $locale)), self::list($cards)]);
    }

    /** @param  list<PostCard>  $cards */
    public static function list(array $cards): string
    {
        return MarkdownText::list(array_map(function (PostCard $card): string {
            $meta = MarkdownText::join([$card->publishedAt?->toDateString(), $card->categoryName], ', ');
            $line = MarkdownText::link($card->title, $card->path).($meta === '' ? '' : ' ('.$meta.')');

            return trim($card->excerpt) === '' ? $line : $line.': '.trim((string) preg_replace('/\s+/u', ' ', $card->excerpt));
        }, $cards));
    }
}
