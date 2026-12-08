<?php

namespace App\Services\Support\Portal;

/** Talep formunda gösterilen tek bilgi bankası önerisi. */
final readonly class ArticleSuggestion
{
    public function __construct(
        public int $entryId,
        public string $title,
        public string $url,
        public ?string $excerpt = null,
    ) {}
}
