<?php

namespace App\Site\Blog\Feed;

use Carbon\CarbonInterface;

/** Üretilmiş besleme: XML gövdesi ve son değişiklik anı. */
final readonly class FeedDocument
{
    public function __construct(
        public string $xml,
        public CarbonInterface $lastModified,
    ) {}
}
