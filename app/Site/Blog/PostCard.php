<?php

namespace App\Site\Blog;

use Carbon\CarbonInterface;

/**
 * Liste ve ilgili-yazı kartlarında gösterilen yazı özeti. Bağlantılar dil önekli site yoludur;
 * kapak görseli yoksa null'dır.
 *
 * @phpstan-type Cover array{url: string, alt: string, width: ?int, height: ?int}
 */
final readonly class PostCard
{
    /**
     * @param  array{url: string, alt: string, width: ?int, height: ?int}|null  $cover
     */
    public function __construct(
        public int $postId,
        public string $title,
        public string $excerpt,
        public string $path,
        public ?CarbonInterface $publishedAt,
        public int $readingMinutes,
        public ?string $authorName,
        public ?string $authorPath,
        public ?string $categoryName,
        public ?string $categoryPath,
        public ?array $cover,
        public bool $featured,
        public ?CarbonInterface $modifiedAt = null,
    ) {}
}
