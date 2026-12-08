<?php

namespace App\Site\Seo\Markdown;

use Carbon\CarbonInterface;

/** Markdown ikizinin çıktısı: gövde, kanonik HTML adresi ve son değişiklik anı. */
final readonly class MarkdownDocument
{
    public function __construct(
        public string $body,
        public string $canonical,
        public ?CarbonInterface $modified,
    ) {}
}
