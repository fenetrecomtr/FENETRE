<?php

namespace App\Site\Blog;

/** Sayfalanmış yazı listesi: o sayfanın kartları ve sayfa bilgisi. */
final readonly class PostListing
{
    /** @param  list<PostCard>  $items */
    public function __construct(
        public array $items,
        public int $page,
        public int $pages,
        public int $total,
    ) {}

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->pages;
    }
}
